<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use Carbon\CarbonImmutable;

interface AutonomousWorkforceRepositoryInterface
{
    /**
     * Mengambil satu proyek berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function findProjectOrFail(int $projectId): array;

    /**
     * Mengambil anggota proyek beserta daftar keahlian dan username Git mereka.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listProjectMembersWithSkills(int $projectId): array;

    /**
     * Mengganti milestone, 30 task, acceptance criteria, dan dependencies proyek secara transaksional.
     *
     * @param  array<int, array<string, mixed>>  $milestones
     * @param  array<int, array<string, mixed>>  $tasks
     * @return array<int, array<string, mixed>>
     */
    public function replaceProjectWbs(int $projectId, array $milestones, array $tasks): array;

    /**
     * Menandai proyek berstatus active dan mengisi published_at.
     *
     * @return array<string, mixed>
     */
    public function markProjectPublished(int $projectId): array;

    /**
     * Mengambil daftar task proyek beserta acceptance criteria dan link Git eksternal.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listProjectTasksWithDetails(int $projectId): array;

    /**
     * Memeriksa apakah tanggal tertentu merupakan hari libur aktif yang menjeda dispatch AI.
     */
    public function isDispatchPausedHoliday(int $companyId, ?int $branchId, string $date): bool;

    /**
     * Mengambil seluruh karyawan berstatus active pada perusahaan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listActiveEmployees(?int $companyId = null): array;

    /**
     * Mencari pengajuan cuti/izin yang sudah disetujui HRD pada tanggal tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findApprovedLeaveForUserOnDate(int $userId, string $date): ?array;

    /**
     * Menggeser seluruh jadwal task berstatus scheduled milik karyawan mulai tanggal tertentu sebesar +N hari kerja.
     */
    public function shiftScheduledTasksForward(int $userId, int $companyId, ?int $branchId, string $fromDate, int $workdaysToShift = 1): int;

    /**
     * Menandai bahwa pengajuan cuti sudah memicu penggeseran jadwal task otomatis.
     */
    public function markLeaveScheduleShifted(int $leaveRequestId): void;

    /**
     * Memeriksa apakah karyawan sudah menerima atau menjalankan task utama pada tanggal tersebut.
     */
    public function hasPrimaryDispatchedTaskOnDate(int $userId, string $date): bool;

    /**
     * Mencari task pull_ahead_active milik karyawan yang belum selesai dari hari sebelumnya.
     *
     * @return array<string, mixed>|null
     */
    public function findUnfinishedPullAheadTask(int $userId): ?array;

    /**
     * Mempromosikan task pull_ahead_active menjadi task wajib utama hari ini.
     *
     * @return array<string, mixed>
     */
    public function promotePullAheadToPrimary(int $taskId, string $todayDate): array;

    /**
     * Mencari task terjadwal paling awal milik karyawan pada tanggal target.
     *
     * @return array<string, mixed>|null
     */
    public function findScheduledTaskForDate(int $userId, string $date): ?array;

    /**
     * Mengaktifkan task terjadwal menjadi in_progress pada jam dispatch 04:00.
     *
     * @return array<string, mixed>
     */
    public function markTaskDispatched(int $taskId): array;

    /**
     * Menyimpan teks AI Morning Briefing pada baris task.
     */
    public function saveTaskMorningBriefing(int $taskId, string $briefing): void;

    /**
     * Mengambil detail satu task beserta proyek, perusahaan, dan acceptance criteria.
     *
     * @return array<string, mixed>
     */
    public function findTaskWithCriteriaOrFail(int $taskId): array;

    /**
     * Mencari task terjadwal berikutnya milik karyawan untuk kandidat Pull-Ahead yang dependensinya sudah tuntas.
     *
     * @return array<string, mixed>|null
     */
    public function findNextEligiblePullAheadTask(int $projectId, int $userId, int $afterDaySequence): ?array;

    /**
     * Membuka task hari berikutnya sebagai pull_ahead_active bebas risiko penalti.
     *
     * @return array<string, mixed>
     */
    public function unlockTaskAsPullAhead(int $taskId): array;

    /**
     * Menyimpan laporan harian beserta bukti lampiran dan daftar centang kriteria karyawan.
     *
     * @param  array<int, int>  $checkedCriterionIds
     * @param  array<int, array{evidence_type: string, title?: string|null, url_or_path: string, metadata_json?: array<string, mixed>|null, is_auto_verified?: bool}>  $evidences
     * @return array<string, mixed>
     */
    public function createDailyReportWithEvidences(
        int $taskId,
        int $userId,
        string $reportDate,
        string $summary,
        int $durationMinutes,
        array $checkedCriterionIds,
        array $evidences,
        CarbonImmutable $submittedAt,
    ): array;

    /**
     * Memperbarui hasil verifikasi AI pada satu baris acceptance criterion.
     */
    public function updateCriterionAudit(int $criterionId, string $aiStatus, string $aiNote): void;

    /**
     * Memperbarui skor keyakinan, rekomendasi aksi, dan ringkasan audit AI pada laporan harian.
     *
     * @return array<string, mixed>
     */
    public function updateDailyReportAudit(
        int $reportId,
        float $confidenceScore,
        string $recommendedAction,
        string $auditSummary,
    ): array;

    /**
     * Menandai task selesai dan menambah streak harian karyawan.
     */
    public function markTaskCompletedAndIncrementStreak(int $taskId, int $userId): void;

    /**
     * Mengambil seluruh task pada tanggal target untuk evaluasi pukul 17:00 WIB.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listTasksForEveningEvaluation(string $date): array;

    /**
     * Memeriksa apakah task memiliki blocker aktif yang melindungi dari penalti otomatis.
     */
    public function hasActivePenaltyProtectingBlocker(int $taskId): bool;

    /**
     * Memeriksa apakah task sudah memiliki laporan harian yang dikirim.
     */
    public function hasDailyReportForTask(int $taskId): bool;

    /**
     * Membuat laporan eskalasi otomatis 17:00 WIB untuk antrean tinjauan HRD tanpa memotong poin langsung.
     */
    public function createEveningEscalationReport(int $taskId, int $userId, string $date): int;

    /**
     * Menyimpan keputusan HRD, mutasi point_ledgers, dan menghitung total poin pelanggaran berjalan.
     *
     * @return array{approval_id: int, report: array<string, mixed>, total_violation_points: int}
     */
    public function recordHrdDecisionAndPoints(
        int $reportId,
        int $reviewerId,
        string $decision,
        int $pointsDelta,
        ?string $reviewerNote,
        string $officialMessage,
    ): array;

    /**
     * Menyimpan draf surat peringatan (Notice / SP1-SP3) hasil SP Drafter Agent.
     *
     * @return array<string, mixed>
     */
    public function createWarningLetterDraft(int $userId, string $level, int $triggerPoints, string $draftContent): array;

    /**
     * Mengambil konteks lengkap kasus banding untuk Dispute Mediator Agent.
     *
     * @return array<string, mixed>
     */
    public function findDisputeContextOrFail(int $disputeId): array;

    /**
     * Menyimpan ringkasan objektif Dispute Mediator Agent ke baris violation_disputes.
     */
    public function saveDisputeMediatorSummary(int $disputeId, string $summary): void;

    /**
     * Mengumpulkan metrik lembur, jumlah task aktif, dan matriks skill karyawan untuk Analyst Agent.
     *
     * @return array<int, array<string, mixed>>
     */
    public function collectWorkforceBurnoutMetrics(int $companyId): array;

    /**
     * Menyimpan rekomendasi pemindahan task dari Analyst Agent dan menandai flag burnout pada lembur.
     *
     * @return array<string, mixed>
     */
    public function createWorkloadRecommendation(
        int $taskId,
        int $fromUserId,
        int $toUserId,
        float $burnoutRiskScore,
        string $reason,
    ): array;

    /**
     * Memperbarui status rekomendasi rebalancing (approved / rejected) dan memindahkan task bila disetujui.
     *
     * @return array<string, mixed>
     */
    public function applyWorkloadRecommendationDecision(int $recommendationId, int $reviewerId, string $decision): array;

    /**
     * Membuat notifikasi In-App Inbox resmi untuk pengguna.
     */
    public function createInAppNotification(
        int $userId,
        string $category,
        string $title,
        string $body,
        ?string $actionUrl = null,
    ): int;
}
