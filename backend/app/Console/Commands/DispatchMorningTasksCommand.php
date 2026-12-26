<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Workforce\MorningDispatchService;
use Illuminate\Console\Command;

class DispatchMorningTasksCommand extends Command
{
    /**
     * Signature dan opsi tanggal opsional untuk scheduler 04:00 WIB.
     *
     * @var string
     */
    protected $signature = 'chronodesk:dispatch-morning {--date= : Tanggal target YYYY-MM-DD (default hari ini WIB)}';

    /**
     * Deskripsi command Artisan.
     *
     * @var string
     */
    protected $description = 'Menjalankan distribusi tugas otomatis pukul 04:00 WIB secara idempoten dengan guard libur dan cuti';

    /**
     * Menjalankan MorningDispatchService.
     */
    public function handle(MorningDispatchService $dispatchService): int
    {
        $dateOption = $this->option('date');
        $targetDate = is_string($dateOption) && $dateOption !== '' ? $dateOption : null;

        $summary = $dispatchService->dispatchForDate($targetDate);

        $this->info(sprintf(
            '[%s] Dispatch=%d | PullAheadPromoted=%d | SkippedExisting=%d | SkippedHoliday=%d | SkippedLeave=%d | Shifted=%d',
            $summary['date'],
            $summary['dispatched_count'],
            $summary['promoted_pull_ahead_count'],
            $summary['skipped_already_dispatched'],
            $summary['skipped_holiday_count'],
            $summary['skipped_leave_count'],
            $summary['shifted_tasks_count'],
        ));

        return self::SUCCESS;
    }
}
