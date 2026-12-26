<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Interfaces\IntegrationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class IntegrationRepository implements IntegrationRepositoryInterface
{
    /**
     * Mengambil daftar konfigurasi kanal integrasi perusahaan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listChannels(?int $companyId = null): array
    {
        $query = DB::table('integration_channels')->orderBy('id');

        if ($companyId !== null) {
            $query->where('company_id', $companyId);
        }

        return $query->get()->map(static function (object $row): array {
            $item = (array) $row;
            $item['config_json'] = is_string($item['config_json'] ?? null)
                ? json_decode($item['config_json'], true)
                : ($item['config_json'] ?? []);

            return $item;
        })->all();
    }

    /**
     * Memperbarui status aktif dan konfigurasi satu kanal integrasi.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function updateChannel(int $channelId, array $attributes): array
    {
        $channel = $this->findChannelOrFail($channelId);

        $updatePayload = [
            'name' => (string) ($attributes['name'] ?? $channel['name']),
            'webhook_endpoint' => $attributes['webhook_endpoint'] ?? $channel['webhook_endpoint'],
            'is_active' => (bool) ($attributes['is_active'] ?? $channel['is_active']),
            'updated_at' => now(),
        ];

        if (array_key_exists('config_json', $attributes) && is_array($attributes['config_json'])) {
            $updatePayload['config_json'] = json_encode($attributes['config_json'], JSON_THROW_ON_ERROR);
        }

        DB::table('integration_channels')->where('id', $channelId)->update($updatePayload);

        return $this->findChannelOrFail($channelId);
    }

    /**
     * Mencari satu kanal integrasi berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function findChannelOrFail(int $channelId): array
    {
        $row = DB::table('integration_channels')->where('id', $channelId)->first();
        if ($row === null) {
            throw new ModelNotFoundException('Kanal integrasi tidak ditemukan.');
        }

        $item = (array) $row;
        $item['config_json'] = is_string($item['config_json'] ?? null)
            ? json_decode($item['config_json'], true)
            : [];

        return $item;
    }

    /**
     * Membuat kode pairing 6 digit untuk menghubungkan akun karyawan dengan bot atau Git.
     *
     * @return array{channel_type: string, pairing_code: string, external_identifier: string}
     */
    public function createOrRefreshPairingCode(
        int $userId,
        string $channelType,
        ?string $externalIdentifier = null,
    ): array {
        $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();
        $placeholderIdentifier = $externalIdentifier !== null && trim($externalIdentifier) !== ''
            ? trim($externalIdentifier)
            : "pending:{$userId}:{$code}";

        $verifiedAt = in_array($channelType, ['github', 'gitlab'], true) && $externalIdentifier !== null
            ? $now
            : null;

        DB::table('user_channel_identities')->updateOrInsert(
            ['user_id' => $userId, 'channel_type' => $channelType],
            [
                'external_identifier' => $placeholderIdentifier,
                'pairing_code' => $code,
                'verified_at' => $verifiedAt,
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        return [
            'channel_type' => $channelType,
            'pairing_code' => $code,
            'external_identifier' => $placeholderIdentifier,
        ];
    }

    /**
     * Memverifikasi kode pairing 6 digit dari pesan masuk bot dan menautkan external_identifier.
     *
     * @return array<string, mixed>|null
     */
    public function verifyPairingCode(string $channelType, string $pairingCode, string $externalIdentifier): ?array
    {
        $row = DB::table('user_channel_identities')
            ->where('channel_type', $channelType)
            ->where('pairing_code', trim($pairingCode))
            ->first();

        if ($row === null) {
            return null;
        }

        $now = now();
        DB::table('user_channel_identities')->where('id', $row->id)->update([
            'external_identifier' => $externalIdentifier,
            'pairing_code' => null,
            'verified_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->findUserByExternalIdentity($channelType, $externalIdentifier);
    }

    /**
     * Mengambil daftar identitas kanal milik seorang pengguna (atau seluruh pengguna bila null).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listIdentities(?int $userId = null): array
    {
        $query = DB::table('user_channel_identities')
            ->join('users', 'users.id', '=', 'user_channel_identities.user_id')
            ->orderBy('user_channel_identities.id')
            ->select([
                'user_channel_identities.*',
                'users.name as user_name',
                'users.email as user_email',
            ]);

        if ($userId !== null) {
            $query->where('user_channel_identities.user_id', $userId);
        }

        return $query->get()->map(static fn (object $row): array => (array) $row)->all();
    }

    /**
     * Mencari identitas kanal terverifikasi milik pengguna pada channel tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findVerifiedIdentityForUser(int $userId, string $channelType): ?array
    {
        $row = DB::table('user_channel_identities')
            ->where('user_id', $userId)
            ->where('channel_type', $channelType)
            ->whereNotNull('verified_at')
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Mencari pengguna berdasarkan external_identifier pada channel tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findUserByExternalIdentity(string $channelType, string $externalIdentifier): ?array
    {
        $row = DB::table('user_channel_identities')
            ->join('users', 'users.id', '=', 'user_channel_identities.user_id')
            ->where('user_channel_identities.channel_type', $channelType)
            ->where('user_channel_identities.external_identifier', $externalIdentifier)
            ->whereNotNull('user_channel_identities.verified_at')
            ->select([
                'users.*',
                'user_channel_identities.external_identifier',
                'user_channel_identities.channel_type',
            ])
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Memeriksa apakah preferensi notifikasi kanal aktif untuk pengguna dan kategori event.
     */
    public function isChannelEnabledForUser(int $userId, string $eventCategory, string $channelColumn): bool
    {
        $allowedColumns = [
            'in_app_enabled',
            'email_enabled',
            'telegram_enabled',
            'whatsapp_enabled',
            'slack_enabled',
        ];

        if (! in_array($channelColumn, $allowedColumns, true)) {
            return false;
        }

        $pref = DB::table('notification_preferences')
            ->where('user_id', $userId)
            ->where('event_category', $eventCategory)
            ->first();

        if ($pref === null) {
            return in_array($channelColumn, ['in_app_enabled', 'telegram_enabled'], true);
        }

        return (bool) ($pref->{$channelColumn} ?? false);
    }

    /**
     * Memeriksa apakah idempotency_key webhook sudah pernah diproses.
     */
    public function webhookKeyExists(string $idempotencyKey): bool
    {
        return DB::table('integration_webhook_logs')
            ->where('idempotency_key', $idempotencyKey)
            ->exists();
    }

    /**
     * Mencatat log komunikasi webhook keluar atau masuk ke tabel integration_webhook_logs.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createWebhookLog(array $attributes): int
    {
        return (int) DB::table('integration_webhook_logs')->insertGetId([
            'channel_type' => (string) $attributes['channel_type'],
            'direction' => (string) $attributes['direction'],
            'idempotency_key' => (string) $attributes['idempotency_key'],
            'http_status' => isset($attributes['http_status']) ? (int) $attributes['http_status'] : null,
            'latency_ms' => (int) ($attributes['latency_ms'] ?? 0),
            'payload_json' => isset($attributes['payload_json'])
                ? json_encode($attributes['payload_json'], JSON_THROW_ON_ERROR)
                : null,
            'status' => (string) ($attributes['status'] ?? 'processed'),
            'created_at' => now(),
        ]);
    }

    /**
     * Memperbarui status HTTP, latency, atau status pemrosesan log webhook.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateWebhookLog(int $logId, array $attributes): void
    {
        $payload = [];

        foreach (['http_status', 'latency_ms', 'status'] as $field) {
            if (array_key_exists($field, $attributes)) {
                $payload[$field] = $attributes[$field];
            }
        }

        if (isset($attributes['payload_json']) && is_array($attributes['payload_json'])) {
            $payload['payload_json'] = json_encode($attributes['payload_json'], JSON_THROW_ON_ERROR);
        }

        if ($payload !== []) {
            DB::table('integration_webhook_logs')->where('id', $logId)->update($payload);
        }
    }

    /**
     * Mengambil satu baris log webhook berdasarkan ID.
     *
     * @return array<string, mixed>
     */
    public function findWebhookLogOrFail(int $logId): array
    {
        $row = DB::table('integration_webhook_logs')->where('id', $logId)->first();
        if ($row === null) {
            throw new ModelNotFoundException('Log webhook tidak ditemukan.');
        }

        $data = (array) $row;
        $data['payload_json'] = is_string($data['payload_json'] ?? null)
            ? json_decode($data['payload_json'], true)
            : [];

        return $data;
    }

    /**
     * Mengambil daftar log webhook secara berhalaman (paginated).
     *
     * @param  array{channel_type?: string|null, direction?: string|null, status?: string|null}  $filters
     */
    public function paginateWebhookLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = DB::table('integration_webhook_logs')->orderByDesc('id');

        if (! empty($filters['channel_type'])) {
            $query->where('channel_type', (string) $filters['channel_type']);
        }

        if (! empty($filters['direction'])) {
            $query->where('direction', (string) $filters['direction']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        return $query->paginate(max(1, min($perPage, 100)));
    }

    /**
     * Menyimpan atau memperbarui tautan Issue/PR GitHub atau GitLab pada task.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function upsertExternalTaskLink(int $taskId, array $attributes): array
    {
        $now = now();
        $existing = DB::table('external_task_links')->where('task_id', $taskId)->first();

        $payload = [
            'provider' => (string) $attributes['provider'],
            'repo_full_name' => (string) $attributes['repo_full_name'],
            'external_issue_number' => (string) $attributes['external_issue_number'],
            'external_issue_url' => (string) $attributes['external_issue_url'],
            'linked_pr_url' => $attributes['linked_pr_url'] ?? ($existing->linked_pr_url ?? null),
            'last_commit_sha' => $attributes['last_commit_sha'] ?? ($existing->last_commit_sha ?? null),
            'sync_status' => (string) ($attributes['sync_status'] ?? 'synced'),
            'last_synced_at' => $now,
            'updated_at' => $now,
        ];

        if ($existing !== null) {
            DB::table('external_task_links')->where('id', $existing->id)->update($payload);
        } else {
            DB::table('external_task_links')->insert(array_merge($payload, [
                'task_id' => $taskId,
                'created_at' => $now,
            ]));
        }

        return (array) DB::table('external_task_links')->where('task_id', $taskId)->first();
    }

    /**
     * Mencari task berdasarkan nomor issue eksternal atau penyebutan kode task pada pesan commit/PR.
     *
     * @return array<string, mixed>|null
     */
    public function resolveTaskFromGitPayload(
        string $provider,
        string $repoFullName,
        ?string $issueNumber,
        string $referenceText,
    ): ?array {
        if ($issueNumber !== null && $issueNumber !== '') {
            $linked = DB::table('external_task_links')
                ->join('tasks', 'tasks.id', '=', 'external_task_links.task_id')
                ->where('external_task_links.provider', $provider)
                ->where('external_task_links.repo_full_name', $repoFullName)
                ->where('external_task_links.external_issue_number', $issueNumber)
                ->select('tasks.*')
                ->first();

            if ($linked !== null) {
                return (array) $linked;
            }
        }

        if (preg_match('/\[(?:TASK|CD)-(\d+)\]/i', $referenceText, $matches) === 1) {
            $taskId = (int) $matches[1];
            $direct = DB::table('tasks')->where('id', $taskId)->first();
            if ($direct !== null) {
                return (array) $direct;
            }
        }

        if (preg_match('/#(\d+)/', $referenceText, $matches) === 1) {
            $mentionedIssue = $matches[1];
            $byIssue = DB::table('external_task_links')
                ->join('tasks', 'tasks.id', '=', 'external_task_links.task_id')
                ->where('external_task_links.provider', $provider)
                ->where('external_task_links.repo_full_name', $repoFullName)
                ->where('external_task_links.external_issue_number', $mentionedIssue)
                ->select('tasks.*')
                ->first();

            if ($byIssue !== null) {
                return (array) $byIssue;
            }

            $byDaySequence = DB::table('tasks')
                ->join('projects', 'projects.id', '=', 'tasks.project_id')
                ->where('projects.git_repo_slug', $repoFullName)
                ->where('tasks.day_sequence', (int) $mentionedIssue)
                ->select('tasks.*')
                ->first();

            if ($byDaySequence !== null) {
                return (array) $byDaySequence;
            }
        }

        return null;
    }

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
    ): array {
        return DB::transaction(static function () use (
            $taskId,
            $assigneeId,
            $evidenceType,
            $title,
            $url,
            $metadata,
            $linkedPrUrl,
            $commitSha,
        ): array {
            $now = now();
            $report = DB::table('daily_reports')
                ->where('task_id', $taskId)
                ->orderByDesc('id')
                ->first();

            if ($report === null) {
                $reportId = (int) DB::table('daily_reports')->insertGetId([
                    'task_id' => $taskId,
                    'user_id' => $assigneeId,
                    'report_date' => $now->toDateString(),
                    'summary' => "Bukti kerja otomatis dari {$evidenceType}: {$title}",
                    'work_duration_minutes' => 240,
                    'hrd_status' => 'pending',
                    'submitted_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $reportId = (int) $report->id;
            }

            $evidenceId = (int) DB::table('report_evidences')->insertGetId([
                'daily_report_id' => $reportId,
                'evidence_type' => $evidenceType,
                'title' => mb_substr($title, 0, 180),
                'url_or_path' => $url,
                'metadata_json' => json_encode($metadata, JSON_THROW_ON_ERROR),
                'is_auto_verified' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $existingLink = DB::table('external_task_links')->where('task_id', $taskId)->first();
            if ($existingLink !== null) {
                DB::table('external_task_links')->where('id', $existingLink->id)->update([
                    'linked_pr_url' => $linkedPrUrl ?? $existingLink->linked_pr_url,
                    'last_commit_sha' => $commitSha ?? $existingLink->last_commit_sha,
                    'last_synced_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return [
                'daily_report_id' => $reportId,
                'evidence_id' => $evidenceId,
            ];
        });
    }

    /**
     * Mencatat absensi check-in cepat melalui perintah bot (/checkin).
     *
     * @return array{already_checked_in: bool, check_in_at: string}
     */
    public function recordBotCheckIn(int $userId, string $sourceChannel, string $date): array
    {
        $existing = DB::table('attendances')
            ->where('user_id', $userId)
            ->whereDate('attendance_date', $date)
            ->first();

        if ($existing !== null && $existing->check_in_at !== null) {
            return [
                'already_checked_in' => true,
                'check_in_at' => (string) $existing->check_in_at,
            ];
        }

        $now = now();
        $shiftId = DB::table('employee_shift_assignments')
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->value('work_shift_id');

        DB::table('attendances')->updateOrInsert(
            ['user_id' => $userId, 'attendance_date' => $date],
            [
                'work_shift_id' => $shiftId !== null ? (int) $shiftId : null,
                'work_mode' => 'remote',
                'source_channel' => $sourceChannel,
                'check_in_at' => $now,
                'status' => 'present',
                'updated_at' => $now,
                'created_at' => $now,
            ],
        );

        return [
            'already_checked_in' => false,
            'check_in_at' => $now->format('H:i').' WIB',
        ];
    }

    /**
     * Mencatat laporan blocker cepat melalui perintah bot (/blocker) dan memberi tahu PM.
     *
     * @return array<string, mixed>|null
     */
    public function recordBotBlockerForActiveTask(int $userId, string $description): ?array
    {
        $activeTask = DB::table('tasks')
            ->join('projects', 'projects.id', '=', 'tasks.project_id')
            ->where('tasks.assigned_to', $userId)
            ->whereIn('tasks.status', ['in_progress', 'pull_ahead_active', 'scheduled'])
            ->orderByRaw("CASE WHEN tasks.status = 'in_progress' THEN 0 WHEN tasks.status = 'pull_ahead_active' THEN 1 ELSE 2 END")
            ->orderBy('tasks.scheduled_date')
            ->select(['tasks.*', 'projects.pm_user_id'])
            ->first();

        if ($activeTask === null) {
            return null;
        }

        $now = now();
        $blockerId = (int) DB::table('task_blockers')->insertGetId([
            'task_id' => $activeTask->id,
            'reported_by' => $userId,
            'helper_user_id' => $activeTask->pm_user_id !== null ? (int) $activeTask->pm_user_id : null,
            'title' => mb_substr('Blocker via Bot: '.$description, 0, 100),
            'impact_level' => 'high',
            'description' => $description,
            'protects_from_penalty' => true,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        if ($activeTask->pm_user_id !== null) {
            DB::table('notifications')->insert([
                'user_id' => (int) $activeTask->pm_user_id,
                'category' => 'blocker_alert',
                'title' => "Blocker Baru pada Tugas #{$activeTask->day_sequence}",
                'body' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return [
            'blocker_id' => $blockerId,
            'task_id' => (int) $activeTask->id,
            'task_title' => (string) $activeTask->title,
        ];
    }

    /**
     * Mengambil task aktif hari ini milik pengguna untuk perintah bot (/today).
     *
     * @return array<string, mixed>|null
     */
    public function findTodayActiveTaskForUser(int $userId, string $date): ?array
    {
        $task = DB::table('tasks')
            ->where('assigned_to', $userId)
            ->where(static function ($q) use ($date): void {
                $q->whereDate('scheduled_date', $date)
                    ->orWhereIn('status', ['in_progress', 'pull_ahead_active']);
            })
            ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 WHEN status = 'pull_ahead_active' THEN 1 ELSE 2 END")
            ->orderBy('day_sequence')
            ->first();

        if ($task === null) {
            return null;
        }

        $row = (array) $task;
        $row['criteria'] = DB::table('task_acceptance_criteria')
            ->where('task_id', $task->id)
            ->orderBy('sort_order')
            ->pluck('criterion_text')
            ->all();

        return $row;
    }
}
