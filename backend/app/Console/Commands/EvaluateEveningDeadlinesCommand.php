<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Workforce\EveningAuditService;
use Illuminate\Console\Command;

class EvaluateEveningDeadlinesCommand extends Command
{
    /**
     * Signature dan opsi tanggal opsional untuk scheduler 17:00 WIB.
     *
     * @var string
     */
    protected $signature = 'chronodesk:evaluate-evening {--date= : Tanggal target YYYY-MM-DD (default hari ini WIB)}';

    /**
     * Deskripsi command Artisan.
     *
     * @var string
     */
    protected $description = 'Mengevaluasi tenggat laporan pukul 17:00 WIB dengan jaminan 0 penalti Pull-Ahead dan eskalasi ke HRD';

    /**
     * Menjalankan EveningAuditService.
     */
    public function handle(EveningAuditService $eveningAuditService): int
    {
        $dateOption = $this->option('date');
        $targetDate = is_string($dateOption) && $dateOption !== '' ? $dateOption : null;

        $summary = $eveningAuditService->evaluateDeadlineForDate($targetDate);

        $this->info(sprintf(
            '[%s] ZeroPenaltyPullAhead=%d | SkippedOff=%d | BlockerProtected=%d | Reported=%d | EscalatedToHrd=%d',
            $summary['date'],
            $summary['zero_penalty_pull_ahead'],
            $summary['skipped_holiday_or_leave'],
            $summary['protected_by_blocker'],
            $summary['already_reported'],
            $summary['escalated_to_hrd'],
        ));

        return self::SUCCESS;
    }
}
