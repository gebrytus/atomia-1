<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Repositories\Interfaces\IntegrationRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TelegramBotService
{
    /**
     * Inisialisasi TelegramBotService dengan repository integrasi.
     */
    public function __construct(
        private readonly IntegrationRepositoryInterface $integrationRepository,
    ) {}

    /**
     * Mengirim pesan outbound ke akun Telegram karyawan yang sudah melakukan pairing (G-27).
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
        if (! $this->integrationRepository->isChannelEnabledForUser($userId, $eventCategory, 'telegram_enabled')) {
            return ['sent' => false, 'log_id' => null, 'status' => 'disabled_by_preference'];
        }

        $identity = $this->integrationRepository->findVerifiedIdentityForUser($userId, 'telegram_bot');
        if ($identity === null) {
            return ['sent' => false, 'log_id' => null, 'status' => 'unpaired'];
        }

        return $this->pushMessage(
            chatId: (string) $identity['external_identifier'],
            text: $messageText,
            idempotencyKey: 'tg-out-'.Str::uuid()->toString(),
            extraMeta: array_merge($extraMeta, ['user_id' => $userId, 'category' => $eventCategory]),
        );
    }

    /**
     * Mengirim pesan langsung ke chat_id Telegram dengan timeout, retry terbatas, dan pencatatan log webhook.
     *
     * @param  array<string, mixed>  $extraMeta
     * @return array{sent: bool, log_id: int, status: string}
     */
    public function pushMessage(
        string $chatId,
        string $text,
        ?string $idempotencyKey = null,
        array $extraMeta = [],
    ): array {
        $key = $idempotencyKey ?? ('tg-out-'.Str::uuid()->toString());
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'meta' => $extraMeta,
        ];

        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => 'telegram_bot',
            'direction' => 'outbound',
            'idempotency_key' => $key,
            'payload_json' => $payload,
            'status' => 'pending',
        ]);

        $botToken = trim((string) config('integrations.telegram.bot_token', ''));
        $apiBase = rtrim((string) config('integrations.telegram.api_base', 'https://api.telegram.org'), '/');
        $timeout = max(3, (int) config('integrations.timeout_seconds', 12));

        if ($botToken === '') {
            $this->integrationRepository->updateWebhookLog($logId, [
                'http_status' => 200,
                'latency_ms' => 1,
                'status' => 'simulated_local',
            ]);

            return ['sent' => true, 'log_id' => $logId, 'status' => 'simulated_local'];
        }

        $startedAt = hrtime(true);

        try {
            $response = Http::timeout($timeout)
                ->retry(2, 150, throw: false)
                ->acceptJson()
                ->post("{$apiBase}/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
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
     * Memverifikasi header X-Telegram-Bot-Api-Secret-Token secara timing-safe.
     */
    public function verifyWebhookSecret(?string $providedSecret): bool
    {
        $expected = trim((string) config('integrations.telegram.webhook_secret', ''));
        if ($expected === '' || $providedSecret === null) {
            return false;
        }

        return hash_equals($expected, trim($providedSecret));
    }

    /**
     * Memproses webhook inbound Telegram untuk pairing 6 digit dan perintah /today, /checkin, /blocker (G-28).
     *
     * @param  array<string, mixed>  $payload
     * @return array{duplicate: bool, reply_text: string|null, command: string}
     */
    public function handleInboundUpdate(array $payload): array
    {
        $updateId = (string) ($payload['update_id'] ?? sha1(json_encode($payload, JSON_THROW_ON_ERROR)));
        $idempotencyKey = "tg-in-{$updateId}";

        if ($this->integrationRepository->webhookKeyExists($idempotencyKey)) {
            return ['duplicate' => true, 'reply_text' => null, 'command' => 'duplicate'];
        }

        $startedAt = hrtime(true);
        $logId = $this->integrationRepository->createWebhookLog([
            'channel_type' => 'telegram_bot',
            'direction' => 'inbound',
            'idempotency_key' => $idempotencyKey,
            'http_status' => 200,
            'payload_json' => $payload,
            'status' => 'processing',
        ]);

        $message = is_array($payload['message'] ?? null) ? $payload['message'] : [];
        $chat = is_array($message['chat'] ?? null) ? $message['chat'] : [];
        $chatId = isset($chat['id']) ? (string) $chat['id'] : '';
        $rawText = trim((string) ($message['text'] ?? ''));

        if ($chatId === '' || $rawText === '') {
            $this->integrationRepository->updateWebhookLog($logId, ['status' => 'ignored']);

            return ['duplicate' => false, 'reply_text' => null, 'command' => 'ignored'];
        }

        [$command, $argument] = $this->parseBotCommand($rawText);
        $replyText = $this->executeCommand($chatId, $command, $argument);

        $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
        $this->integrationRepository->updateWebhookLog($logId, [
            'latency_ms' => $latencyMs,
            'status' => 'processed',
        ]);

        if ($replyText !== '') {
            $this->pushMessage($chatId, $replyText, "tg-reply-{$updateId}", ['command' => $command]);
        }

        return [
            'duplicate' => false,
            'reply_text' => $replyText,
            'command' => $command,
        ];
    }

    /**
     * Memisahkan nama perintah bot dan argumen teks setelahnya.
     *
     * @return array{0: string, 1: string}
     */
    private function parseBotCommand(string $rawText): array
    {
        $parts = preg_split('/\s+/', $rawText, 2) ?: [$rawText];
        $cmd = mb_strtolower(explode('@', $parts[0])[0]);
        $arg = isset($parts[1]) ? trim($parts[1]) : '';

        return [$cmd, $arg];
    }

    /**
     * Menjalankan logika bisnis untuk perintah interaktif bot Telegram.
     */
    private function executeCommand(string $chatId, string $command, string $argument): string
    {
        if ($command === '/start') {
            if ($argument === '') {
                return 'Gunakan format /start <kode_6_digit> dari halaman Integrasi Kanal untuk menghubungkan akunmu.';
            }

            $pairedUser = $this->integrationRepository->verifyPairingCode('telegram_bot', $argument, $chatId);
            if ($pairedUser === null) {
                return 'Kode pairing tidak valid atau sudah kedaluwarsa. Buat kode baru dari web.';
            }

            return "Akun Telegram berhasil terhubung dengan {$pairedUser['name']}. Gunakan /today, /checkin, atau /blocker.";
        }

        $user = $this->integrationRepository->findUserByExternalIdentity('telegram_bot', $chatId);
        if ($user === null) {
            return 'Akun Telegram ini belum terhubung. Buka halaman Integrasi Kanal dan kirim /start <kode_6_digit>.';
        }

        $userId = (int) $user['id'];
        $today = now('Asia/Jakarta')->toDateString();

        return match ($command) {
            '/today', '/status' => $this->buildTodayTaskReply($userId, $today),
            '/checkin' => $this->buildCheckInReply($userId, $today),
            '/blocker' => $this->buildBlockerReply($userId, $argument),
            default => 'Perintah tersedia: /today (lihat tugas), /checkin (catat jam masuk), /blocker <alasan> (lapor hambatan).',
        };
    }

    /**
     * Menyusun balasan ringkasan tugas hari ini untuk perintah /today.
     */
    private function buildTodayTaskReply(int $userId, string $today): string
    {
        $task = $this->integrationRepository->findTodayActiveTaskForUser($userId, $today);
        if ($task === null) {
            return 'Belum ada tugas aktif terjadwal untukmu hari ini.';
        }

        $modeLabel = ((bool) $task['is_pull_ahead'] || $task['status'] === 'pull_ahead_active')
            ? 'Tugas Lebih Awal (0 Penalti)'
            : 'Tugas Utama Hari Ini';

        /** @var array<int, string> $criteria */
        $criteria = $task['criteria'] ?? [];
        $criteriaLines = $criteria !== []
            ? "\nKriteria:\n- ".implode("\n- ", $criteria)
            : '';

        return "[{$modeLabel}] Hari #{$task['day_sequence']}: {$task['title']}{$criteriaLines}";
    }

    /**
     * Menyusun balasan pencatatan absensi untuk perintah /checkin.
     */
    private function buildCheckInReply(int $userId, string $today): string
    {
        $result = $this->integrationRepository->recordBotCheckIn($userId, 'telegram_bot', $today);
        if ($result['already_checked_in']) {
            return "Jam masuk hari ini sudah tercatat sebelumnya ({$result['check_in_at']}).";
        }

        return "Jam masuk tercatat pukul {$result['check_in_at']}. Selamat bekerja.";
    }

    /**
     * Menyusun balasan pelaporan hambatan kerja untuk perintah /blocker.
     */
    private function buildBlockerReply(int $userId, string $description): string
    {
        if (mb_strlen($description) < 10) {
            return 'Jelaskan hambatan minimal 10 karakter. Contoh: /blocker Menunggu akses kredensial staging API.';
        }

        $recorded = $this->integrationRepository->recordBotBlockerForActiveTask($userId, $description);
        if ($recorded === null) {
            return 'Tidak ditemukan tugas aktif untuk dilampirkan blocker.';
        }

        return "Blocker tercatat untuk tugas '{$recorded['task_title']}'. PM sudah diberi tahu dan proteksi penalti aktif.";
    }
}
