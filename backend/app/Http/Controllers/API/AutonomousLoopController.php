<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Workforce\DecideHrdApprovalRequest;
use App\Http\Requests\Workforce\SubmitDailyReportRequest;
use App\Http\Resources\PayloadResource;
use App\Services\AI\Agents\AuditorAgentService;
use App\Services\AI\Agents\GovernanceAgentsService;
use App\Services\AI\Agents\PlannerAgentService;
use App\Services\Integrations\GitSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AutonomousLoopController extends Controller
{
    /**
     * Inisialisasi AutonomousLoopController untuk WBS 30 hari, audit laporan, HRD approval, dan mediasi banding.
     */
    public function __construct(
        private readonly PlannerAgentService $plannerAgent,
        private readonly AuditorAgentService $auditorAgent,
        private readonly GovernanceAgentsService $governanceAgents,
        private readonly GitSyncService $gitSyncService,
    ) {}

    /**
     * Menjalankan Planner Agent untuk memecah proyek menjadi 30 micro-task harian unik beserta criteria.
     */
    public function generateProjectBreakdown(Request $request, int $projectId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $result = $this->plannerAgent->generateThirtyDayBreakdown($projectId, $actor);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Rencana kerja 30 hari berhasil disusun.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Proyek tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AutonomousLoopController@generateProjectBreakdown', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menyusun rencana kerja 30 hari.', statusCode: 500);
        }
    }

    /**
     * Mempublikasikan jadwal proyek 30 hari dan otomatis menyinkronkan ke GitHub/GitLab Issues.
     */
    public function publishProject(Request $request, int $projectId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $result = $this->plannerAgent->publishProjectSchedule($projectId, $actor);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Jadwal proyek berhasil dipublikasikan.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Proyek tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AutonomousLoopController@publishProject', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mempublikasikan jadwal proyek.', statusCode: 500);
        }
    }

    /**
     * Menyinkronkan task proyek secara manual ke GitHub atau GitLab Issues.
     */
    public function syncProjectGit(int $projectId): JsonResponse
    {
        try {
            $result = $this->gitSyncService->syncProjectTasksToGitIssues($projectId);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Sinkronisasi Issue repositori Git selesai.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Proyek tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AutonomousLoopController@syncProjectGit', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menyinkronkan Issue Git.', statusCode: 500);
        }
    }

    /**
     * Mengirim laporan harian + bukti, memicu Auditor Agent, dan membuka Pull-Ahead bila < 15:00 WIB.
     */
    public function submitTaskReport(SubmitDailyReportRequest $request, int $taskId): JsonResponse
    {
        try {
            $employee = $request->user();
            if ($employee === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $validated = $request->validated();
            $submittedAt = isset($validated['submitted_at'])
                ? CarbonImmutable::parse((string) $validated['submitted_at'], 'Asia/Jakarta')
                : null;

            $result = $this->auditorAgent->submitAndAuditDailyReport(
                taskId: $taskId,
                employee: $employee,
                payload: $validated,
                submittedAt: $submittedAt,
            );

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Laporan harian berhasil dikirim dan diverifikasi.',
                statusCode: 201,
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Tugas tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AutonomousLoopController@submitTaskReport', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memproses laporan harian.', statusCode: 500);
        }
    }

    /**
     * Memproses keputusan HRD (Approve / Override / Revisi) pada laporan harian.
     */
    public function decideApproval(DecideHrdApprovalRequest $request, int $reportId): JsonResponse
    {
        try {
            $reviewer = $request->user();
            if ($reviewer === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $validated = $request->validated();
            $result = $this->governanceAgents->decideHrdApproval(
                reportId: $reportId,
                reviewer: $reviewer,
                decision: (string) $validated['decision'],
                pointsDelta: (int) $validated['points_delta'],
                reviewerNote: $validated['reviewer_note'] ?? null,
            );

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Keputusan tinjauan HRD berhasil disimpan dan dikirim.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Laporan harian tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AutonomousLoopController@decideApproval', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menyimpan keputusan HRD.', statusCode: 500);
        }
    }

    /**
     * Menyusun ringkasan objektif kasus banding menggunakan Dispute Mediator Agent.
     */
    public function mediateDispute(int $disputeId): JsonResponse
    {
        try {
            $result = $this->governanceAgents->summarizeDisputeCase($disputeId);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Ringkasan kronologi banding berhasil disusun.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Kasus banding tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AutonomousLoopController@mediateDispute', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menyusun ringkasan banding.', statusCode: 500);
        }
    }
}
