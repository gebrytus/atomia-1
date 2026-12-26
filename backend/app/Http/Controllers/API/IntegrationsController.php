<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\GeneratePairingCodeRequest;
use App\Http\Requests\Integrations\UpdateIntegrationChannelRequest;
use App\Http\Resources\PayloadResource;
use App\Services\Integrations\IntegrationHubService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class IntegrationsController extends Controller
{
    /**
     * Inisialisasi IntegrationsController dengan IntegrationHubService.
     */
    public function __construct(
        private readonly IntegrationHubService $integrationHub,
    ) {}

    /**
     * Menampilkan daftar kanal integrasi perusahaan (Telegram, WhatsApp, GitHub, GitLab).
     */
    public function channels(Request $request): JsonResponse
    {
        try {
            $companyId = $request->user()?->company_id;
            $channels = $this->integrationHub->listChannels($companyId !== null ? (int) $companyId : null);

            return ResponseHelper::success(
                data: PayloadResource::collection($channels),
                message: 'Daftar kanal integrasi berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@channels', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil daftar kanal integrasi.', statusCode: 500);
        }
    }

    /**
     * Memperbarui konfigurasi atau status aktif kanal integrasi.
     */
    public function updateChannel(UpdateIntegrationChannelRequest $request, int $channelId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $updated = $this->integrationHub->updateChannel($channelId, $request->validated(), $actor);

            return ResponseHelper::success(
                data: new PayloadResource($updated),
                message: 'Konfigurasi kanal integrasi berhasil diperbarui.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Kanal integrasi tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@updateChannel', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memperbarui kanal integrasi.', statusCode: 500);
        }
    }

    /**
     * Menguji koneksi pengiriman sebuah kanal integrasi.
     */
    public function testChannel(Request $request, int $channelId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $result = $this->integrationHub->testChannelConnection($channelId, $actor);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Pengujian koneksi kanal selesai dijalankan.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Kanal integrasi tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@testChannel', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menguji koneksi kanal.', statusCode: 500);
        }
    }

    /**
     * Membuat kode pairing 6 digit untuk menghubungkan akun karyawan dengan bot atau Git.
     */
    public function generatePairingCode(GeneratePairingCodeRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            if ($user === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $validated = $request->validated();
            $pairing = $this->integrationHub->generatePairingCode(
                user: $user,
                channelType: (string) $validated['channel_type'],
                externalIdentifier: $validated['external_identifier'] ?? null,
            );

            return ResponseHelper::success(
                data: new PayloadResource($pairing),
                message: 'Kode pairing 6 digit berhasil dibuat.',
                statusCode: 201,
            );
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@generatePairingCode', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal membuat kode pairing.', statusCode: 500);
        }
    }

    /**
     * Menampilkan daftar identitas kanal yang terhubung.
     */
    public function identities(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if ($user === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $scopedUserId = $user->hasPermission('manage_integrations') ? null : (int) $user->getKey();
            $identities = $this->integrationHub->listIdentities($scopedUserId);

            return ResponseHelper::success(
                data: PayloadResource::collection($identities),
                message: 'Daftar identitas kanal berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@identities', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil identitas kanal.', statusCode: 500);
        }
    }

    /**
     * Menampilkan log komunikasi webhook keluar/masuk secara berhalaman (paginated).
     */
    public function logs(Request $request): JsonResponse
    {
        try {
            $perPage = max(1, min((int) $request->query('per_page', 20), 100));
            $paginator = $this->integrationHub->listWebhookLogs([
                'channel_type' => is_string($request->query('channel_type')) ? $request->query('channel_type') : null,
                'direction' => is_string($request->query('direction')) ? $request->query('direction') : null,
                'status' => is_string($request->query('status')) ? $request->query('status') : null,
            ], $perPage);

            return ResponseHelper::paginated(
                collection: PayloadResource::collection($paginator->getCollection()),
                paginator: $paginator,
                message: 'Log komunikasi webhook berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@logs', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil log webhook.', statusCode: 500);
        }
    }

    /**
     * Menjalankan ulang (1-Klik Replay) pengiriman atau pemrosesan sebuah log webhook.
     */
    public function replay(Request $request, int $logId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $result = $this->integrationHub->replayWebhookLog($logId, $actor);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Pengiriman ulang webhook berhasil dijalankan.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Log webhook tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('IntegrationsController@replay', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan replay webhook.', statusCode: 500);
        }
    }
}
