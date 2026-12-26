<?php

declare(strict_types=1);

namespace App\Services\Workforce;

use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use Carbon\CarbonImmutable;

class EveningAuditService
{
    /**
     * Inisialisasi EveningAuditService dengan repository workforce.
     */
    public function __construct(
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
    ) {}

    /**
     * Mengevaluasi kepatuhan laporan pukul 17:00 WIB dengan menjamin 0 penalti pada Pull-Ahead, Cuti, Libur, & Blocker (G-23 & G-24).
     *
     * @return array{date: string, zero_penalty_pull_ahead: int, skipped_holiday_or_leave: int, protected_by_blocker: int, already_reported: int, escalated_to_hrd: int}
     */
    public function evaluateDeadlineForDate(?string $targetDate = null): array
    {
        $date = $targetDate !== null
            ? CarbonImmutable::parse($targetDate, 'Asia/Jakarta')->toDateString()
            : CarbonImmutable::now('Asia/Jakarta')->toDateString();

        $tasks = $this->workforceRepository->listTasksForEveningEvaluation($date);

        $stats = [
            'date' => $date,
            'zero_penalty_pull_ahead' => 0,
            'skipped_holiday_or_leave' => 0,
            'protected_by_blocker' => 0,
            'already_reported' => 0,
            'escalated_to_hrd' => 0,
        ];

        foreach ($tasks as $task) {
            $taskId = (int) $task['id'];
            $userId = (int) $task['assigned_to'];
            $companyId = (int) $task['company_id'];
            $branchId = isset($task['user_branch_id']) ? (int) $task['user_branch_id'] : null;

            // Invariant Zero-Penalty Pull-Ahead: task pull-ahead belum tuntas dijamin 0 pelanggaran & lanjut besok.
            if ((bool) $task['is_pull_ahead'] || $task['status'] === 'pull_ahead_active') {
                $stats['zero_penalty_pull_ahead']++;

                continue;
            }

            if ($this->workforceRepository->isDispatchPausedHoliday($companyId, $branchId, $date)
                || $this->workforceRepository->findApprovedLeaveForUserOnDate($userId, $date) !== null) {
                $stats['skipped_holiday_or_leave']++;

                continue;
            }

            if ($this->workforceRepository->hasDailyReportForTask($taskId)) {
                $stats['already_reported']++;

                continue;
            }

            if ($this->workforceRepository->hasActivePenaltyProtectingBlocker($taskId)) {
                $stats['protected_by_blocker']++;

                continue;
            }

            $this->workforceRepository->createEveningEscalationReport($taskId, $userId, $date);
            $stats['escalated_to_hrd']++;
        }

        return $stats;
    }
}
