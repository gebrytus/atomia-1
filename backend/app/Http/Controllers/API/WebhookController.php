<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\PayloadResource;
use App\Services\Integrations\GitSyncService;
use App\Services\Integrations\TelegramBotService;
use App\Services\Integrations\WhatsAppBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    /**
     * Inisialisasi WebhookController untuk Telegram, WhatsApp, GitHub, dan GitLab inbound webhooks.
     */
    public function __construct(
        private readonly TelegramBotService $telegramBot,
        private readonly WhatsAppBotService $whatsAppBot,
        private readonly GitSyncService $gitSyncService,
    ) {}

    /**
     * Menerima webhook inbound Telegram dengan verifikasi X-Telegram-Bot-Api-Secret-Token (G-28).
     */
    public function telegram(Request $request): JsonResponse
    {
        try {
            $secretHeader = $request->header('X-Telegram-Bot-Api-Secret-Token');
            if (! $this->telegramBot->verifyWebhookSecret($secretHeader)) {
                return ResponseHelper::error(message: 'Tanda tangan secret Telegram tidak valid.', statusCode: 401);
            }

            /** @var array<string, mixed> $payload */
            $payload = $request->all();
            $result = $this->telegramBot->handleInboundUpdate($payload);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Webhook Telegram berhasil diproses.',
            );
        } catch (\Throwable $exception) {
            Log::error('WebhookController@telegram', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memproses webhook Telegram.', statusCode: 500);
        }
    }

    /**
     * Menerima webhook inbound WhatsApp dengan verifikasi secret header (G-29).
     */
    public function whatsapp(Request $request): JsonResponse
    {
        try {
            $secretHeader = $request->header('X-WhatsApp-Webhook-Secret') ?? $request->header('X-Webhook-Secret');
            if (! $this->whatsAppBot->verifyWebhookSecret($secretHeader)) {
                return ResponseHelper::error(message: 'Tanda tangan secret WhatsApp tidak valid.', statusCode: 401);
            }

            /** @var array<string, mixed> $payload */
            $payload = $request->all();
            $result = $this->whatsAppBot->handleInboundWebhook($payload);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Webhook WhatsApp berhasil diproses.',
            );
        } catch (\Throwable $exception) {
            Log::error('WebhookController@whatsapp', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memproses webhook WhatsApp.', statusCode: 500);
        }
    }

    /**
     * Menerima webhook inbound GitHub dengan verifikasi HMAC-SHA256 X-Hub-Signature-256 (G-31).
     */
    public function github(Request $request): JsonResponse
    {
        try {
            $rawBody = $request->getContent();
            $signature = $request->header('X-Hub-Signature-256');

            if (! $this->gitSyncService->verifyGitHubSignature($rawBody, $signature)) {
                return ResponseHelper::error(message: 'Signature HMAC GitHub tidak valid.', statusCode: 401);
            }

            $event = (string) ($request->header('X-GitHub-Event') ?? 'push');
            $deliveryId = (string) ($request->header('X-GitHub-Delivery') ?? sha1($rawBody));
            /** @var array<string, mixed> $payload */
            $payload = $request->all();

            $result = $this->gitSyncService->handleGitHubInbound($event, $deliveryId, $payload);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Webhook GitHub berhasil diproses.',
            );
        } catch (\Throwable $exception) {
            Log::error('WebhookController@github', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memproses webhook GitHub.', statusCode: 500);
        }
    }

    /**
     * Menerima webhook inbound GitLab dengan verifikasi X-Gitlab-Token (G-31).
     */
    public function gitlab(Request $request): JsonResponse
    {
        try {
            $token = $request->header('X-Gitlab-Token');
            if (! $this->gitSyncService->verifyGitLabToken($token)) {
                return ResponseHelper::error(message: 'Token webhook GitLab tidak valid.', statusCode: 401);
            }

            $event = (string) ($request->header('X-Gitlab-Event') ?? 'Merge Request Hook');
            $deliveryId = (string) ($request->header('X-Gitlab-Event-UUID') ?? sha1($request->getContent() ?: Str::uuid()->toString()));
            /** @var array<string, mixed> $payload */
            $payload = $request->all();

            $result = $this->gitSyncService->handleGitLabInbound($event, $deliveryId, $payload);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Webhook GitLab berhasil diproses.',
            );
        } catch (\Throwable $exception) {
            Log::error('WebhookController@gitlab', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memproses webhook GitLab.', statusCode: 500);
        }
    }
}
