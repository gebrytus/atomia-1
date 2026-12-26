<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface IntegrationRepositoryInterface
{
    /**
     * Mengambil daftar konfigurasi kanal integrasi perusahaan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listChannels(?int $companyId = null): array;

    /**
     * Memperbarui status aktif dan konfigurasi satu kanal integrasi.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function updateChannel(int $channelId, array $attributes): array;

    /**
     * Mencari satu kanal integrasi berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function findChannelOrFail(int $channelId): array;

    /**
     * Membuat kode pairing 6 digit untuk menghubungkan akun karyawan dengan bot atau Git.
     *
     * @return array{channel_type: string, pairing_code: string, external_identifier: string}
     */
    public function createOrRefreshPairingCode(int $userId, string $channelType, ?string $externalIdentifier = null): array;

    /**
     * Memverifikasi kode pairing 6 digit dari pesan masuk bot dan menautkan external_identifier.
     *
     * @return array<string, mixed>|null
     */
    public function verifyPairingCode(string $channelType, string $pairingCode, string $externalIdentifier): ?array;

    /**
     * Mengambil daftar identitas kanal milik seorang pengguna (atau seluruh pengguna bila null).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listIdentities(?int $userId = null): array;

    /**
     * Mencari identitas kanal terverifikasi milik pengguna pada channel tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findVerifiedIdentityForUser(int $userId, string $channelType): ?array;

    /**
     * Mencari pengguna berdasarkan external_identifier pada channel tertentu (contoh: telegram chat_id).
     *
     * @return array<string, mixed>|null
     */
    public function findUserByExternalIdentity(string $channelType, string $externalIdentifier): ?array;

    /**
     * Memeriksa apakah preferensi notifikasi kanal aktif untuk pengguna dan kategori event.
     */
    public function isChannelEnabledForUser(int $userId, string $eventCategory, string $channelColumn): bool;

    /**
     * Memeriksa apakah idempotency_key webhook sudah pernah diproses.
     */
    public function webhookKeyExists(string $idempotencyKey): bool;

    /**
     * Mencatat log komunikasi webhook keluar atau masuk ke tabel integration_webhook_logs.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createWebhookLog(array $attributes): int;

    /**
     * Memperbarui status HTTP, latency, atau status pemrosesan log webhook.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateWebhookLog(int $logId, array $attributes): void;

    /**
     * Mengambil satu baris log webhook berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function findWebhookLogOrFail(int $logId): array;

    /**
     * Mengambil daftar log webhook secara berhalaman (paginated).
     *
     * @param  array{channel_type?: string|null, direction?: string|null, status?: string|null}  $filters
     */
    public function paginateWebhookLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * Menyimpan atau memperbarui tautan Issue/PR GitHub atau GitLab pada task.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function upsertExternalTaskLink(int $taskId, array $attributes): array;

    /**
     * Mencari task berdasarkan nomor issue eksternal atau penyebutan kode task pada pesan commit/PR.
     *
     * @return array<string, mixed>|null
     */
    public function resolveTaskFromGitPayload(string $provider, string $repoFullName, ?string $issueNumber, string $referenceText): ?array;

    /**
     * Melampirkan bukti otomatis dari commit atau PR/MR Git ke laporan harian task terkait.
     *
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    public function attachGitAutoEvidenceToTask(
        int $taskId,
        int $assigneeId,
        string $evidenceType,
        string $title,
        string $url,
        array $metadata,
        ?string $linkedPrUrl = null,
        ?string $commitSha = null,
    ): array;

    /**
     * Mencatat absensi check-in cepat melalui perintah bot (/checkin).
     *
     * @return array{already_checked_in: bool, check_in_at: string}
     */
    public function recordBotCheckIn(int $userId, string $sourceChannel, string $date): array;

    /**
     * Mencatat laporan blocker cepat melalui perintah bot (/blocker) dan memberi tahu PM.
     *
     * @return array<string, mixed>|null
     */
    public function recordBotBlockerForActiveTask(int $userId, string $description): ?array;

    /**
     * Mengambil task aktif hari ini milik pengguna untuk perintah bot (/today).
     *
     * @return array<string, mixed>|null
     */
    public function findTodayActiveTaskForUser(int $userId, string $date): ?array;
}
