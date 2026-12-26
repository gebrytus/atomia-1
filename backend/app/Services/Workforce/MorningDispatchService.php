<?php

declare(strict_types=1);

namespace App\Services\Workforce;

use App\Repositories\Interfaces\AutonomousWorkforceRepositoryInterface;
use App\Services\AI\Agents\MessengerAgentService;
use Carbon\CarbonImmutable;

class MorningDispatchService
{
    /**
     * Inisialisasi MorningDispatchService dengan repository workforce dan MessengerAgentService.
     */
    public function __construct(
        private readonly AutonomousWorkforceRepositoryInterface $workforceRepository,
        private readonly MessengerAgentService $messengerAgent,
    ) {}

    /**
     * Menjalankan distribusi tugas harian pukul 04:00 WIB secara idempoten dengan guard libur, cuti, dan promosi Pull-Ahead (G-22).
     *
     * @return array{date: string, dispatched_count: int, promoted_pull_ahead_count: int, skipped_already_dispatched: int, skipped_holiday_count: int, skipped_leave_count: int, shifted_tasks_count: int}
     */
    public function dispatchForDate(?string $targetDate = null, ?int $companyId = null): array
    {
        $date = $targetDate !== null
            ? CarbonImmutable::parse($targetDate, 'Asia/Jakarta')->toDateString()
            : CarbonImmutable::now('Asia/Jakarta')->toDateString();

        $employees = $this->workforceRepository->listActiveEmployees($companyId);

        $stats = [
            'date' => $date,
            'dispatched_count' => 0,
            'promoted_pull_ahead_count' => 0,
            'skipped_already_dispatched' => 0,
            'skipped_holiday_count' => 0,
            'skipped_leave_count' => 0,
            'shifted_tasks_count' => 0,
        ];

        foreach ($employees as $employee) {
            $userId = (int) $employee['id'];
            $empCompanyId = isset($employee['company_id']) ? (int) $employee['company_id'] : 0;
            $branchId = isset($employee['branch_id']) ? (int) $employee['branch_id'] : null;

            if ($this->workforceRepository->hasPrimaryDispatchedTaskOnDate($userId, $date)) {
                $stats['skipped_already_dispatched']++;

                continue;
            }

            if ($empCompanyId > 0 && $this->workforceRepository->isDispatchPausedHoliday($empCompanyId, $branchId, $date)) {
                $stats['skipped_holiday_count']++;
                $stats['shifted_tasks_count'] += $this->workforceRepository->shiftScheduledTasksForward(
                    userId: $userId,
                    companyId: $empCompanyId,
                    branchId: $branchId,
                    fromDate: $date,
                    workdaysToShift: 1,
                );

                continue;
            }

            $approvedLeave = $this->workforceRepository->findApprovedLeaveForUserOnDate($userId, $date);
            if ($approvedLeave !== null) {
                $stats['skipped_leave_count']++;

                if ((bool) $approvedLeave['auto_shift_tasks'] && ! (bool) $approvedLeave['ai_schedule_shifted'] && $empCompanyId > 0) {
                    $daysCount = max(1, (int) ($approvedLeave['total_days'] ?? 1));
                    $shifted = $this->workforceRepository->shiftScheduledTasksForward(
                        userId: $userId,
                        companyId: $empCompanyId,
                        branchId: $branchId,
                        fromDate: $date,
                        workdaysToShift: $daysCount,
                    );
                    $this->workforceRepository->markLeaveScheduleShifted((int) $approvedLeave['id']);
                    $stats['shifted_tasks_count'] += $shifted;
                }

                continue;
            }

            $unfinishedPullAhead = $this->workforceRepository->findUnfinishedPullAheadTask($userId);
            if ($unfinishedPullAhead !== null) {
                if ($empCompanyId > 0) {
                    $existingToday = $this->workforceRepository->findScheduledTaskForDate($userId, $date);
                    if ($existingToday !== null && (int) $existingToday['id'] !== (int) $unfinishedPullAhead['id']) {
                        $stats['shifted_tasks_count'] += $this->workforceRepository->shiftScheduledTasksForward(
                            userId: $userId,
                            companyId: $empCompanyId,
                            branchId: $branchId,
                            fromDate: $date,
                            workdaysToShift: 1,
                        );
                    }
                }

                $promoted = $this->workforceRepository->promotePullAheadToPrimary((int) $unfinishedPullAhead['id'], $date);
                $this->messengerAgent->deliverMorningBriefing($promoted, $employee, promotedFromPullAhead: true);
                $stats['promoted_pull_ahead_count']++;

                continue;
            }

            $scheduledTask = $this->workforceRepository->findScheduledTaskForDate($userId, $date);
            if ($scheduledTask === null) {
                continue;
            }

            $dispatched = $this->workforceRepository->markTaskDispatched((int) $scheduledTask['id']);
            $this->messengerAgent->deliverMorningBriefing($dispatched, $employee, promotedFromPullAhead: false);
            $stats['dispatched_count']++;
        }

        return $stats;
    }
}
