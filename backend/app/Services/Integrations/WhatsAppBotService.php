<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Repositories\Interfaces\IntegrationRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class WhatsAppBotService
{
    /**
     * Inisialisasi WhatsAppBotService dengan repository integrasi.
     */
    public function __construct(
        private readonly IntegrationRepositoryInterface $integrationRepository,
    ) {}

    /**
     * Mengirim notifikasi WhatsApp outbound ke nomor karyawan yang sudah terverifikasi (G-29).
     *
     * @param  array<string, mixed>  $extraMeta
     * @return array{sent: bool, log_id: int|null, status: string}
     */
    public function sendToUser(
        int $userId,
        string $eventCategory,
        string $messageText,
        array $extraMeta = [],
    ): array {
        if (! $this->integrationRepository->isChannelEnabledForUser($userId, $eventCategory, 'whatsapp_enabled')) {
            return ['sent' => false, 'log_id' => null, 'status' => 'disabled_by_preference'];
        }

        $identity = $this->integrationRepository->findVerifiedIdentityForUser($userId, 'whatsapp_bot');
        if ($identity === null) {
            return ['sent' => false, 'log_id' => null, 'status' => 'unpaired'];
        }

        return $this->pushAlert(
            phoneNumber: (string) $identity['external_identifier'],
            messageText: $messageText,
            idempotencyKey: 'wa-out-'.Str::uuid()->toString(),
            extraMeta: array_merge($extraMeta, ['user_id' => $userId, 'category' => $eventCategory]),
        );
    }

    /**
     * Mengirim pesan ke HTTP Gateway WhatsApp dengan timeout eksplisit, retry terbatas, dan log webhook.
     *
     * @param  array<string, mixed>  $extraMeta
     * @return array{sent: bool, log_id: int, status: string}
     */
    public function pushAlert(
        string $phoneNumber,
        string $messageText,
        ?string $idempotencyKey = null,
        array $extraMeta = [],
    ): array {
        $key = $idempotencyKey ?? ('wa-out-'.Str::uuid()->toString());
        $payload = [
            'to' => $phoneNumber,
            'message' => $messageText,
            'meta' => $extraMeta,
        ];

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => 'whatsapp_bot',
            'direction' => 'outbound',
            'idempotency_key' => $key,
            'payload_json' => $payload,
            'status' => 'pending',
        ]);

        $gatewayUrl = trim((string) config('integrations.whatsapp.gateway_url', ''));
        $apiToken = trim((string) config('integrations.whatsapp.api_token', ''));
        $timeout = max(3, (int) config('integrations.timeout_seconds', 12));

        if ($gatewayUrl === '') {
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => 200,
                'latency_ms' => 1,
                'status' => 'simulated_local',
            ]);

            return ['sent' => true, 'log_id' => $logId, 'status' => 'simulated_local'];
        }

        $startedAt = hrtime(true);

        try {
            $request = Http::timeout($timeout)->retry(2, 150, throw: false)->acceptJson();
            if ($apiToken !== '') {
                $request = $request->withToken($apiToken);
            }

            $response = $request->post($gatewayUrl, [
                'to' => $phoneNumber,
                'message' => $messageText,
            ]);

            $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
            $ok = $response->successful();

            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => $response->status(),
                'latency_ms' => $latencyMs,
                'status' => $ok ? 'delivered' : 'failed',
            ]);

            return [
                'sent' => $ok,
                'log_id' => $logId,
                'status' => $ok ? 'delivered' : 'failed',
            ];
        } catch (\Throwable $exception) {
            $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => 503,
                'latency_ms' => $latencyMs,
                'status' => 'failed',
                'payload_json' => array_merge($payload, ['error' => $exception->getMessage()]),
            ]);

            return ['sent' => false, 'log_id' => $logId, 'status' => 'failed'];
        }
    }

    /**
     * Memverifikasi secret header webhook WhatsApp secara timing-safe.
     */
    public function verifyWebhookSecret(?string $providedSecret): bool
    {
        $expected = trim((string) config('integrations.whatsapp.webhook_secret', ''));
        if ($expected === '' || $providedSecret === null) {
            return false;
        }

        return hash_equals($expected, trim($providedSecret));
    }

    /**
     * Memproses webhook inbound WhatsApp secara idempoten (pairing & check-in cepat).
     *
     * @param  array<string, mixed>  $payload
     * @return array{duplicate: bool, status: string, reply_text: string|null}
     */
    public function handleInboundWebhook(array $payload): array
    {
        $messageId = (string) ($payload['message_id'] ?? sha1(json_encode($payload, JSON_THROW_ON_ERROR)));
        $idempotencyKey = "wa-in-{$messageId}";

        if ($this->integrationRepository->webhookKeyExists($idempotencyKey)) {
            return ['duplicate' => true, 'status' => 'duplicate', 'reply_text' => null];
        }

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => 'whatsapp_bot',
            'direction' => 'inbound',
            'idempotency_key' => $idempotencyKey,
            'http_status' => 200,
            'payload_json' => $payload,
            'status' => 'processing',
        ]);

        $fromPhone = trim((string) ($payload['from'] ?? ''));
        $text = trim((string) ($payload['text'] ?? ''));

        if ($fromPhone === '' || $text === '') {
            $this->integrationRepository->updateWebhookLog($logId, ['status' => 'ignored']);

            return ['duplicate' => false, 'status' => 'ignored', 'reply_text' => null];
        }

        $replyText = null;
        if (preg_match('/^\/?pair\s+(\d{6})$/i', $text, $matches) === 1) {
            $paired = $this->integrationRepository->verifyPairingCode('whatsapp_bot', $matches[1], $fromPhone);
            $replyText = $paired !== null
                ? "Nomor WhatsApp terhubung dengan {$paired['name']}."
                : 'Kode pairing tidak valid.';
        } elseif (mb_strtolower($text) === '/checkin') {
            $user = $this->integrationRepository->findUserByExternalIdentity('whatsapp_bot', $fromPhone);
            if ($user !== null) {
                $res = $this->integrationRepository->recordBotCheckIn((int) $user['id'], 'whatsapp_bot', now('Asia/Jakarta')->toDateString());
                $replyText = $res['already_checked_in']
                    ? "Jam masuk sudah tercatat sebelumnya ({$res['check_in_at']})."
                    : "Jam masuk tercatat pukul {$res['check_in_at']}.";
            }
        }

        $this->integrationRepository->updateWebhookLog($logId, ['status' => 'processed']);

        if ($replyText !== null) {
            $this->pushAlert($fromPhone, $replyText, "wa-reply-{$messageId}");
        }

        return ['duplicate' => false, 'status' => 'processed', 'reply_text' => $replyText];
    }
}
