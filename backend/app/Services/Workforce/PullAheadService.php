<?php

declare(strict_types=1);

namespace App\Services\Workforce;

use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Services\AI\Agents\MessengerAgentService;
use App\Services\Integrations\GitSyncService;
use Carbon\CarbonImmutable;

class PullAheadService
{
    /**
     * Inisialisasi PullAheadService dengan repository workforce, MessengerAgent, dan GitSyncService.
     */
    public function __construct(
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly MessengerAgentService $messengerAgent,
        private readonly GitSyncService $gitSyncService,
    ) {}

    /**
     * Membuka tugas hari berikutnya berstatus pull_ahead_active apabila tugas wajib selesai sebelum pukul 15:00 WIB (G-23).
     *
     * @param  array<string, mixed>  $completedTask
     * @param  array<string, mixed>  $employee
     * @return array<string, mixed>|null
     */
    public function tryUnlockNextTask(
        array $completedTask,
        array $employee,
        CarbonImmutable $submittedAt,
    ): ?array {
        if ((bool) ($completedTask['is_pull_ahead'] ?? false)) {
            return null;
        }

        $timezone = (string) ($completedTask['company_timezone'] ?? 'Asia/Jakarta');
        $cutoffTime = (string) ($completedTask['pull_ahead_cutoff_time'] ?? '15:00:00');
        $localSubmitted = $submittedAt->setTimezone($timezone);
        $cutoffMoment = CarbonImmutable::parse($localSubmitted->toDateString().' '.$cutoffTime, $timezone);

        if ($localSubmitted->greaterThanOrEqualTo($cutoffMoment)) {
            return null;
        }

        $userId = (int) $employee['id'];
        if ($this->workforceRepository->findUnfinishedPullAheadTask($userId) !== null) {
            return null;
        }

        $nextCandidate = $this->workforceRepository->findNextEligiblePullAheadTask(
            projectId: (int) $completedTask['project_id'],
            userId: $userId,
            afterDaySequence: (int) $completedTask['day_sequence'],
        );

        if ($nextCandidate === null) {
            return null;
        }

        $unlocked = $this->workforceRepository->unlockTaskAsPullAhead((int) $nextCandidate['id']);

        $gitProvider = (string) ($unlocked['sync_to_git_provider'] ?? 'none');
        $gitRepo = trim((string) ($unlocked['git_repo_slug'] ?? ''));
        if (in_array($gitProvider, ['github', 'gitlab'], true) && $gitRepo !== '' && empty($unlocked['external_link'])) {
            $unlocked['external_link'] = $this->gitSyncService->syncSingleTaskIssue($unlocked, $gitProvider, $gitRepo);
        }

        $this->messengerAgent->deliverPullAheadUnlocked($unlocked, $employee);

        return $unlocked;
    }
}
