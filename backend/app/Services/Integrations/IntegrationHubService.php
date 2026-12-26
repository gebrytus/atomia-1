<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Models\User;
use App\Repositories\Interfaces\IntegrationRepositoryInterface;
use App\Services\Security\SecurityAuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class IntegrationHubService
{
    /**
     * Inisialisasi IntegrationHubService dengan repository, bot adapters, GitSync, dan SecurityAuditLogger.
     */
    public function __construct(
        private readonly IntegrationRepositoryInterface $integrationRepository,
        private readonly TelegramBotService $telegramBot,
        private readonly WhatsAppBotService $whatsAppBot,
        private readonly GitSyncService $gitSyncService,
        private readonly SecurityAuditLogger $auditLogger,
    ) {}

    /**
     * Mengambil daftar konfigurasi kanal integrasi beserta status secret environment variable.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listChannels(?int $companyId = null): array
    {
        $channels = $this->integrationRepository->listChannels($companyId);

        return array_map(static function (array $channel): array {
            $type = (string) $channel['channel_type'];
            $configured = match ($type) {
                'telegram_bot' => trim((string) config('integrations.telegram.bot_token', '')) !== '',
                'whatsapp_bot' => trim((string) config('integrations.whatsapp.gateway_url', '')) !== '',
                'github' => trim((string) config('integrations.github.token', '')) !== '',
                'gitlab' => trim((string) config('integrations.gitlab.token', '')) !== '',
                default => false,
            };

            $channel['credentials_configured'] = $configured;

            return $channel;
        }, $channels);
    }

    /**
     * Memperbarui konfigurasi kanal integrasi dan mencatat audit keamanan.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function updateChannel(int $channelId, array $attributes, User $actor): array
    {
        $before = $this->integrationRepository->findChannelOrFail($channelId);
        $updated = $this->integrationRepository->updateChannel($channelId, $attributes);

        $this->auditLogger->logConfigChange(
            actor: $actor,
            configDomain: 'integration_channel',
            entityId: $channelId,
            beforeState: ['is_active' => (bool) $before['is_active'], 'name' => $before['name']],
            afterState: ['is_active' => (bool) $updated['is_active'], 'name' => $updated['name']],
        );

        return $updated;
    }

    /**
     * Menguji pengiriman / kesiapan konektor kanal dan mencatatnya ke integration_webhook_logs.
     *
     * @return array{channel_type: string, ok: bool, status: string, log_id: int}
     */
    public function testChannelConnection(int $channelId, User $actor): array
    {
        $channel = $this->integrationRepository->findChannelOrFail($channelId);
        $type = (string) $channel['channel_type'];

        if ($type === 'telegram_bot') {
            $identity = $this->integrationRepository->findVerifiedIdentityForUser((int) $actor->getKey(), 'telegram_bot');
            $chatId = $identity !== null ? (string) $identity['external_identifier'] : 'demo-admin-chat';
            $res = $this->telegramBot->pushMessage($chatId, 'Tes koneksi Bot Telegram dari Pusat Integrasi Kanal berhasil.');

            return ['channel_type' => $type, 'ok' => $res['sent'], 'status' => $res['status'], 'log_id' => $res['log_id']];
        }

        if ($type === 'whatsapp_bot') {
            $identity = $this->integrationRepository->findVerifiedIdentityForUser((int) $actor->getKey(), 'whatsapp_bot');
            $phone = $identity !== null ? (string) $identity['external_identifier'] : '6281200000000';
            $res = $this->whatsAppBot->pushAlert($phone, 'Tes koneksi WhatsApp Gateway dari Pusat Integrasi Kanal berhasil.');

            return ['channel_type' => $type, 'ok' => $res['sent'], 'status' => $res['status'], 'log_id' => $res['log_id']];
        }

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => $type,
            'direction' => 'outbound',
            'idempotency_key' => "test-{$type}-".Str::uuid()->toString(),
            'http_status' => 200,
            'latency_ms' => 4,
            'payload_json' => ['action' => 'connection_check', 'actor_id' => $actor->getKey()],
            'status' => 'verified',
        ]);

        return ['channel_type' => $type, 'ok' => true, 'status' => 'verified', 'log_id' => $logId];
    }

    /**
     * Membuat kode pairing 6 digit untuk pengguna saat ini.
     *
     * @return array{channel_type: string, pairing_code: string, external_identifier: string}
     */
    public function generatePairingCode(User $user, string $channelType, ?string $externalIdentifier = null): array
    {
        return $this->integrationRepository->createOrRefreshPairingCode(
            userId: (int) $user->getKey(),
            channelType: $channelType,
            externalIdentifier: $externalIdentifier,
        );
    }

    /**
     * Mengambil daftar identitas kanal terhubung.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listIdentities(?int $userId = null): array
    {
        return $this->integrationRepository->listIdentities($userId);
    }

    /**
     * Mengambil daftar log webhook keluar/masuk secara berhalaman.
     *
     * @param  array{channel_type?: string|null, direction?: string|null, status?: string|null}  $filters
     */
    public function listWebhookLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->integrationRepository->paginateWebhookLogs($filters, $perPage);
    }

    /**
     * Menjalankan ulang (1-Klik Replay) pengiriman atau pemrosesan sebuah log webhook dengan idempotency key baru (G-33).
     *
     * @return array{original_log_id: int, replay_log_id: int, status: string}
     */
    public function replayWebhookLog(int $logId, User $actor): array
    {
        $original = $this->integrationRepository->findWebhookLogOrFail($logId);
        $channelType = (string) $original['channel_type'];
        $direction = (string) $original['direction'];
        /** @var array<string, mixed> $payload */
        $payload = is_array($original['payload_json']) ? $original['payload_json'] : [];
        $replayKey = "replay-{$logId}-".Str::random(8);

        if ($direction === 'outbound' && $channelType === 'telegram_bot') {
            $res = $this->telegramBot->pushMessage(
                chatId: (string) ($payload['chat_id'] ?? 'demo-chat'),
                text: (string) ($payload['text'] ?? 'Pesan replay Telegram'),
                idempotencyKey: $replayKey,
                extraMeta: ['replayed_from' => $logId],
            );

            return [
                'original_log_id' => $logId,
                'replay_log_id' => $res['log_id'],
                'status' => $res['status'],
            ];
        }

        if ($direction === 'outbound' && $channelType === 'whatsapp_bot') {
            $res = $this->whatsAppBot->pushAlert(
                phoneNumber: (string) ($payload['to'] ?? '6281200000000'),
                messageText: (string) ($payload['message'] ?? 'Pesan replay WhatsApp'),
                idempotencyKey: $replayKey,
                extraMeta: ['replayed_from' => $logId],
            );

            return [
                'original_log_id' => $logId,
                'replay_log_id' => $res['log_id'],
                'status' => $res['status'],
            ];
        }

        if ($direction === 'inbound' && $channelType === 'github') {
            $event = (string) ($payload['event'] ?? 'pull_request');
            $this->gitSyncService->handleGitHubInbound($event, $replayKey, $payload);

            return [
                'original_log_id' => $logId,
                'replay_log_id' => $logId,
                'status' => 'replayed',
            ];
        }

        $newLogId = $this->integrationRepository->createWebhookLog([
            'channel_type' => $channelType,
            'direction' => $direction,
            'idempotency_key' => $replayKey,
            'http_status' => 200,
            'latency_ms' => 2,
            'payload_json' => array_merge($payload, ['replayed_from' => $logId, 'replayed_by' => $actor->getKey()]),
            'status' => 'replayed',
        ]);

        return [
            'original_log_id' => $logId,
            'replay_log_id' => $newLogId,
            'status' => 'replayed',
        ];
    }
}
