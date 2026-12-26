<?php

declare(strict_types=1);

namespace App\Services\Demo;

use App\Models\User;
use App\Repositories\Interfaces\DemoSimulatorRepositoryInterface;
use App\Services\AI\Agents\AuditorAgentService;
use App\Services\AI\Agents\GovernanceAgentsService;
use App\Services\Integrations\GitSyncService;
use App\Services\Workforce\EveningAuditService;
use App\Services\Workforce\MorningDispatchService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class DemoSimulatorService
{
    /**
     * Inisialisasi DemoSimulatorService untuk menjalankan seluruh siklus demo 3 menit (G-34).
     */
    public function __construct(
        private readonly DemoSimulatorRepositoryInterface $demoRepository,
        private readonly MorningDispatchService $morningDispatch,
        private readonly EveningAuditService $eveningAudit,
        private readonly AuditorAgentService $auditorAgent,
        private readonly GovernanceAgentsService $governanceAgents,
        private readonly GitSyncService $gitSyncService,
    ) {}

    /**
     * Mengambil snapshot metrik demo terkini.
     *
     * @return array<string, mixed>
     */
    public function getState(): array
    {
        return $this->demoRepository->getDemoSnapshot();
    }

    /**
     * Tahap 1 — Simulasi pukul 04:00 WIB: Auto-Dispatch, Sync GitHub Issues, dan Morning Briefing.
     *
     * @return array<string, mixed>
     */
    public function simulateMorning0400(): array
    {
        $target = $this->ensureSeededTarget();
        $gitSync = $this->gitSyncService->syncProjectTasksToGitIssues($target['project_id']);
        $dispatch = $this->morningDispatch->dispatchForDate($target['date'], $target['company_id']);

        return [
            'stage' => '04:00_morning_dispatch',
            'dispatch' => $dispatch,
            'git_sync_count' => $gitSync['synced_count'],
            'state' => $this->demoRepository->getDemoSnapshot(),
        ];
    }

    /**
     * Tahap 2 — Simulasi Webhook GitHub Pull Request: Auto-Evidence terlampir otomatis pada tugas aktif.
     *
     * @return array<string, mixed>
     */
    public function simulateGitHubPullRequest(): array
    {
        $target = $this->ensureSeededTarget();
        $deliveryId = 'demo-pr-'.Str::random(10);

        $inbound = $this->gitSyncService->handleGitHubInbound(
            event: 'pull_request',
            deliveryId: $deliveryId,
            payload: [
                'action' => 'opened',
                'repository' => ['full_name' => $target['repo_slug']],
                'pull_request' => [
                    'title' => "[CD-{$target['task_id']}] Implementasi tugas Hari #{$target['day_sequence']} beserta feature test",
                    'body' => "Menyelesaikan seluruh acceptance criteria untuk [CD-{$target['task_id']}].",
                    'html_url' => "https://github.com/{$target['repo_slug']}/pull/{$target['day_sequence']}",
                    'state' => 'open',
                    'changed_files' => 4,
                    'additions' => 148,
                    'deletions' => 12,
                    'head' => ['sha' => substr(sha1($deliveryId), 0, 12)],
                ],
            ],
        );

        return [
            'stage' => 'github_pr_webhook',
            'webhook_result' => $inbound,
            'state' => $this->demoRepository->getDemoSnapshot(),
        ];
    }

    /**
     * Tahap 3 — Simulasi pukul 12:00 WIB: Selesai cepat < 15:00 -> Audit AI Lulus -> Unlock Pull-Ahead Besok.
     *
     * @return array<string, mixed>
     */
    public function simulateEarlyFinish1200(): array
    {
        $target = $this->ensureSeededTarget();
        $employee = User::query()->findOrFail($target['assignee_id']);
        $noonMoment = CarbonImmutable::parse($target['date'].' 12:00:00', 'Asia/Jakarta');

        $auditResult = $this->auditorAgent->submitAndAuditDailyReport(
            taskId: $target['task_id'],
            employee: $employee,
            payload: [
                'summary' => "Seluruh kriteria wajib Hari #{$target['day_sequence']} selesai diimplementasikan dan lulus pengujian otomatis sebelum pukul 12:00 WIB.",
                'work_duration_minutes' => 210,
                'checked_criteria_ids' => $target['criterion_ids'],
                'evidences' => [
                    [
                        'evidence_type' => 'github_pr',
                        'title' => "PR #{$target['day_sequence']} — Lulus CI & Feature Test",
                        'url_or_path' => "https://github.com/{$target['repo_slug']}/pull/{$target['day_sequence']}",
                    ],
                ],
            ],
            submittedAt: $noonMoment,
        );

        return [
            'stage' => '12:00_early_pull_ahead',
            'completed_task_id' => $target['task_id'],
            'task_status' => $auditResult['task_status'],
            'confidence_score' => $auditResult['report']['ai_confidence_score'],
            'unlocked_pull_ahead' => $auditResult['unlocked_pull_ahead_task'] !== null ? [
                'id' => $auditResult['unlocked_pull_ahead_task']['id'],
                'day_sequence' => $auditResult['unlocked_pull_ahead_task']['day_sequence'],
                'title' => $auditResult['unlocked_pull_ahead_task']['title'],
                'status' => $auditResult['unlocked_pull_ahead_task']['status'],
            ] : null,
            'state' => $this->demoRepository->getDemoSnapshot(),
        ];
    }

    /**
     * Tahap 4 — Simulasi pukul 17:00 WIB: Evaluasi tenggat (0 penalti untuk Pull-Ahead & eskalasi tugas terlewat ke HRD).
     *
     * @return array<string, mixed>
     */
    public function simulateEvening1700(): array
    {
        $snapshot = $this->demoRepository->getDemoSnapshot();
        $date = (string) ($snapshot['active_date'] ?? now('Asia/Jakarta')->toDateString());
        $evaluation = $this->eveningAudit->evaluateDeadlineForDate($date);

        return [
            'stage' => '17:00_evening_evaluation',
            'evaluation' => $evaluation,
            'state' => $this->demoRepository->getDemoSnapshot(),
        ];
    }

    /**
     * Tahap 5 — Simulasi Analyst Agent Burnout & Skill Rebalancing Scan.
     *
     * @return array<string, mixed>
     */
    public function simulateBurnoutScan(): array
    {
        $target = $this->ensureSeededTarget();
        $this->demoRepository->ensureSampleOvertimeSignal($target['assignee_id'], $target['date']);
        $scan = $this->governanceAgents->scanBurnoutAndRecommendRebalance($target['company_id']);

        return [
            'stage' => 'burnout_rebalance_scan',
            'scan' => $scan,
            'state' => $this->demoRepository->getDemoSnapshot(),
        ];
    }

    /**
     * Reset bersih seluruh data simulasi kembali ke titik awal proyek 30 hari.
     *
     * @return array<string, mixed>
     */
    public function resetDemo(): array
    {
        $this->demoRepository->resetDemoOperationalState();

        return [
            'stage' => 'reset_complete',
            'state' => $this->demoRepository->getDemoSnapshot(),
        ];
    }

    /**
     * Memastikan database memiliki proyek demo siap jalan sebelum tahap simulasi dieksekusi.
     *
     * @return array{project_id: int, company_id: int, date: string, task_id: int, day_sequence: int, repo_slug: string, assignee_id: int, criterion_ids: array<int, int>}
     */
    private function ensureSeededTarget(): array
    {
        $target = $this->demoRepository->resolveDemoTargetTask();
        if ($target === null) {
            $this->demoRepository->resetDemoOperationalState();
            $target = $this->demoRepository->resolveDemoTargetTask();
        }

        if ($target === null) {
            throw new \RuntimeException('Gagal menyiapkan data proyek demo.');
        }

        return $target;
    }
}
