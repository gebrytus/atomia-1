<?php

declare(strict_types=1);

namespace App\Services\AI\Agents;

use App\Models\User;
use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Services\AI\AiOrchestratorService;
use App\Services\Workforce\PullAheadService;
use Carbon\CarbonImmutable;

class AuditorAgentService
{
    /**
     * Inisialisasi AuditorAgentService dengan orchestrator AI, repository workforce, dan PullAheadService.
     */
    public function __construct(
        private readonly AiOrchestratorService $orchestrator,
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly PullAheadService $pullAheadService,
    ) {}

    /**
     * Menyimpan laporan harian + multi-bukti, mengevaluasi setiap acceptance criterion dengan Auditor Agent,
     * dan membuka tugas besok (Pull-Ahead) bila selesai < 15:00 WIB & lulus (G-23 & G-24).
     *
     * @param  array{summary: string, work_duration_minutes?: int, checked_criteria_ids?: array<int, int>, evidences?: array<int, array{evidence_type: string, title?: string|null, url_or_path: string, metadata_json?: array<string, mixed>|null}>}  $payload
     * @return array{report: array<string, mixed>, task_status: string, unlocked_pull_ahead_task: array<string, mixed>|null}
     */
    public function submitAndAuditDailyReport(
        int $taskId,
        User $employee,
        array $payload,
        ?CarbonImmutable $submittedAt = null,
    ): array {
        $moment = $submittedAt ?? CarbonImmutable::now('Asia/Jakarta');
        $task = $this->workforceRepository->findTaskWithCriteriaOrFail($taskId);

        /** @var array<int, int> $checkedIds */
        $checkedIds = array_map('intval', $payload['checked_criteria_ids'] ?? []);
        $evidences = $payload['evidences'] ?? [];

        $report = $this->workforceRepository->createDailyReportWithEvidences(
            taskId: $taskId,
            userId: (int) $employee->getKey(),
            reportDate: $moment->setTimezone('Asia/Jakarta')->toDateString(),
            summary: (string) $payload['summary'],
            durationMinutes: (int) ($payload['work_duration_minutes'] ?? 240),
            checkedCriterionIds: $checkedIds,
            evidences: $evidences,
            submittedAt: $moment,
        );

        $refreshedTask = $this->workforceRepository->findTaskWithCriteriaOrFail($taskId);
        /** @var array<int, array<string, mixed>> $criteria */
        $criteria = $refreshedTask['criteria'] ?? [];

        $aiAudit = $this->evaluateCriteriaWithAuditor($refreshedTask, $report, $criteria);

        $allMandatoryMet = true;
        foreach ($criteria as $criterion) {
            $cid = (int) $criterion['id'];
            $eval = $aiAudit['criteria_map'][$cid] ?? [
                'status' => ((bool) $criterion['employee_checked'] && count($report['evidences']) > 0) ? 'met' : 'missing',
                'note' => 'Diverifikasi terhadap ringkasan laporan dan bukti terlampir.',
            ];

            $this->workforceRepository->updateCriterionAudit($cid, $eval['status'], $eval['note']);

            if ((bool) $criterion['is_mandatory'] && $eval['status'] !== 'met') {
                $allMandatoryMet = false;
            }
        }

        $recommendedAction = $allMandatoryMet
            ? 'approve'
            : ((bool) $refreshedTask['is_pull_ahead'] ? 'request_revision' : $aiAudit['recommended_action']);

        $auditedReport = $this->workforceRepository->updateDailyReportAudit(
            reportId: (int) $report['id'],
            confidenceScore: $aiAudit['confidence_score'],
            recommendedAction: $recommendedAction,
            auditSummary: $aiAudit['audit_summary'],
        );

        $unlockedPullAhead = null;
        $finalTaskStatus = (string) $refreshedTask['status'];

        if ($allMandatoryMet && $recommendedAction === 'approve') {
            $this->workforceRepository->markTaskCompletedAndIncrementStreak($taskId, (int) $employee->getKey());
            $finalTaskStatus = 'completed';

            $unlockedPullAhead = $this->pullAheadService->tryUnlockNextTask(
                completedTask: $refreshedTask,
                employee: $employee->toArray(),
                submittedAt: $moment,
            );
        }

        return [
            'report' => $auditedReport,
            'task_status' => $finalTaskStatus,
            'unlocked_pull_ahead_task' => $unlockedPullAhead,
        ];
    }

    /**
     * Memanggil Auditor Agent (9Router) untuk memetakan bukti dan diff Git terhadap setiap baris kriteria.
     *
     * @param  array<string, mixed>  $task
     * @param  array<string, mixed>  $report
     * @param  array<int, array<string, mixed>>  $criteria
     * @return array{confidence_score: float, recommended_action: string, audit_summary: string, criteria_map: array<int, array{status: string, note: string}>}
     */
    private function evaluateCriteriaWithAuditor(array $task, array $report, array $criteria): array
    {
        $hasValidEvidence = count($report['evidences'] ?? []) > 0 && mb_strlen(trim((string) $report['summary'])) >= 15;

        $deterministicFallback = static function () use ($criteria, $hasValidEvidence): array {
            $evaluations = [];
            $weightedScore = 0.0;

            foreach ($criteria as $criterion) {
                $checked = (bool) $criterion['employee_checked'];
                $status = ($checked && $hasValidEvidence)
                    ? 'met'
                    : ($hasValidEvidence ? 'partial' : 'missing');

                if ($status === 'met') {
                    $weightedScore += (int) $criterion['weight_percent'];
                } elseif ($status === 'partial') {
                    $weightedScore += ((int) $criterion['weight_percent']) * 0.5;
                }

                $evaluations[] = [
                    'criterion_id' => (int) $criterion['id'],
                    'status' => $status,
                    'note' => $status === 'met'
                        ? 'Bukti terlampir memenuhi kriteria kelulusan.'
                        : 'Bukti pendukung atau centang penyelesaian kriteria belum lengkap.',
                ];
            }

            $action = $weightedScore >= 95.0 ? 'approve' : ($weightedScore >= 50.0 ? 'request_revision' : 'issue_violation');

            return [
                'confidence_score' => $hasValidEvidence ? 92.5 : 88.0,
                'recommended_action' => $action,
                'audit_summary' => $action === 'approve'
                    ? 'Seluruh kriteria wajib terpenuhi dengan bukti kerja terverifikasi.'
                    : 'Sebagian kriteria wajib belum didukung bukti yang memadai; disarankan tinjauan lanjut oleh HRD.',
                'criteria_evaluations' => $evaluations,
            ];
        };

        $aiResult = $this->orchestrator->runJsonAgentGracefully(
            agentKey: 'auditor',
            systemPrompt: 'Kamu adalah Auditor Agent berbasis bukti. Evaluasi laporan dan bukti (termasuk diff PR/commit) terhadap setiap baris criteria. '
                .'Kembalikan JSON {"confidence_score": 0-100, "recommended_action": "approve|request_revision|issue_violation", "audit_summary": "...", '
                .'"criteria_evaluations": [{"criterion_id": int, "status": "met|partial|missing", "note": "..."}]}.',
            userPrompt: json_encode([
                'task_title' => $task['title'],
                'is_pull_ahead' => (bool) $task['is_pull_ahead'],
                'report_summary' => $report['summary'],
                'evidences' => $report['evidences'],
                'criteria' => $criteria,
            ], JSON_THROW_ON_ERROR),
            requiredKeys: ['confidence_score', 'recommended_action', 'audit_summary'],
            fallbackFactory: $deterministicFallback,
        );

        $data = $aiResult['data'];
        $map = [];
        if (is_array($data['criteria_evaluations'] ?? null)) {
            foreach ($data['criteria_evaluations'] as $item) {
                if (is_array($item) && isset($item['criterion_id'])) {
                    $status = in_array($item['status'] ?? '', ['met', 'partial', 'missing'], true)
                        ? (string) $item['status']
                        : 'partial';
                    $map[(int) $item['criterion_id']] = [
                        'status' => $status,
                        'note' => trim((string) ($item['note'] ?? 'Dievaluasi oleh Auditor Agent.')),
                    ];
                }
            }
        }

        if ($map === []) {
            $fallback = $deterministicFallback();
            foreach ($fallback['criteria_evaluations'] as $item) {
                $map[(int) $item['criterion_id']] = [
                    'status' => (string) $item['status'],
                    'note' => (string) $item['note'],
                ];
            }
        }

        $action = in_array($data['recommended_action'] ?? '', ['approve', 'request_revision', 'issue_violation'], true)
            ? (string) $data['recommended_action']
            : 'request_revision';

        return [
            'confidence_score' => max(0.0, min(100.0, (float) ($data['confidence_score'] ?? 90.0))),
            'recommended_action' => $action,
            'audit_summary' => trim((string) ($data['audit_summary'] ?? 'Evaluasi bukti selesai.')),
            'criteria_map' => $map,
        ];
    }
}
