<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Exceptions\NineRouterException;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\AI\ReviewWorkloadRecommendationRequest;
use App\Http\Requests\AI\StoreAiPromptRequest;
use App\Http\Requests\AI\UpdateAiAgentConfigRequest;
use App\Http\Resources\AiAgentConfigResource;
use App\Http\Resources\AiProviderSyncResource;
use App\Http\Resources\PayloadResource;
use App\Services\AI\Agents\GovernanceAgentsService;
use App\Services\AI\AiOrchestratorService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class AiController extends Controller
{
    /**
     * Inisialisasi AiController dengan AiOrchestratorService dan GovernanceAgentsService.
     */
    public function __construct(
        private readonly AiOrchestratorService $orchestrator,
        private readonly GovernanceAgentsService $governanceAgents,
    ) {}

    /**
     * Menampilkan ringkasan server provider 9Router beserta katalog model yang tersimpan.
     */
    public function providerOverview(): JsonResponse
    {
        try {
            $overview = $this->orchestrator->getProviderOverview();

            return ResponseHelper::success(
                data: new PayloadResource($overview),
                message: 'Ringkasan provider 9Router berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@providerOverview', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil data provider AI.', statusCode: 500);
        }
    }

    /**
     * Menampilkan konfigurasi 6 spesialis agen AI 9Router.
     */
    public function configs(): JsonResponse
    {
        try {
            $configs = $this->orchestrator->getAgentConfigurations();

            return ResponseHelper::success(
                data: AiAgentConfigResource::collection($configs),
                message: 'Konfigurasi agen AI berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@configs', ['exception' => $exception]);

            return ResponseHelper::error(
                message: 'Gagal mengambil konfigurasi agen AI.',
                statusCode: 500,
            );
        }
    }

    /**
     * Memperbarui konfigurasi model utama/fallback dan temperatur satu agen AI.
     */
    public function updateConfig(UpdateAiAgentConfigRequest $request, string $agentKey): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            /** @var array{primary_model: string, fallback_model?: string|null, temperature: float, max_tokens: int, is_active?: bool} $validated */
            $validated = $request->validated();
            $updated = $this->orchestrator->updateAgentConfiguration($agentKey, $validated, $actor);

            return ResponseHelper::success(
                data: new AiAgentConfigResource($updated),
                message: 'Konfigurasi agen berhasil disimpan.',
            );
        } catch (InvalidArgumentException $exception) {
            return ResponseHelper::error(message: $exception->getMessage(), statusCode: 422);
        } catch (\Throwable $exception) {
            Log::error('AiController@updateConfig', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memperbarui konfigurasi agen.', statusCode: 500);
        }
    }

    /**
     * Menyinkronkan katalog model aktif dari server 9Router (/v1/models).
     */
    public function syncModels(): JsonResponse
    {
        try {
            $result = $this->orchestrator->syncProviderCatalog();

            return ResponseHelper::success(
                data: new AiProviderSyncResource($result),
                message: 'Daftar model 9Router berhasil disinkronkan.',
            );
        } catch (NineRouterException $exception) {
            return ResponseHelper::error(
                message: $exception->getMessage(),
                statusCode: $exception->statusCode,
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@syncModels', ['exception' => $exception]);

            return ResponseHelper::error(
                message: 'Gagal menyinkronkan katalog model 9Router.',
                statusCode: 500,
            );
        }
    }

    /**
     * Menampilkan riwayat versi template prompt per agen.
     */
    public function prompts(Request $request): JsonResponse
    {
        try {
            $agentKey = $request->query('agent_key');
            $prompts = $this->orchestrator->listPrompts(is_string($agentKey) ? $agentKey : null);

            return ResponseHelper::success(
                data: PayloadResource::collection($prompts),
                message: 'Daftar versi prompt berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@prompts', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil daftar versi prompt.', statusCode: 500);
        }
    }

    /**
     * Menyimpan versi baru template prompt untuk sebuah agen AI.
     */
    public function storePrompt(StoreAiPromptRequest $request): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $validated = $request->validated();
            $created = $this->orchestrator->createPromptVersion(
                agentKey: (string) $validated['agent_key'],
                systemPrompt: (string) $validated['system_prompt'],
                userPromptTemplate: (string) $validated['user_prompt_template'],
                actor: $actor,
                activate: (bool) ($validated['activate'] ?? true),
            );

            return ResponseHelper::success(
                data: new PayloadResource($created),
                message: 'Versi prompt baru berhasil disimpan.',
                statusCode: 201,
            );
        } catch (InvalidArgumentException $exception) {
            return ResponseHelper::error(message: $exception->getMessage(), statusCode: 422);
        } catch (\Throwable $exception) {
            Log::error('AiController@storePrompt', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menyimpan versi prompt.', statusCode: 500);
        }
    }

    /**
     * Mengaktifkan versi prompt tertentu sebagai prompt produksi agen terkait.
     */
    public function activatePrompt(Request $request, int $promptId): JsonResponse
    {
        try {
            $actor = $request->user();
            if ($actor === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $activated = $this->orchestrator->activatePromptVersion($promptId, $actor);

            return ResponseHelper::success(
                data: new PayloadResource($activated),
                message: 'Versi prompt berhasil diaktifkan.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Versi prompt tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AiController@activatePrompt', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengaktifkan versi prompt.', statusCode: 500);
        }
    }

    /**
     * Menampilkan log telemetri eksekusi AI secara berhalaman (paginated).
     */
    public function logs(Request $request): JsonResponse
    {
        try {
            $perPage = max(1, min((int) $request->query('per_page', 20), 100));
            $paginator = $this->orchestrator->listLogs([
                'agent_key' => is_string($request->query('agent_key')) ? $request->query('agent_key') : null,
                'status' => is_string($request->query('status')) ? $request->query('status') : null,
            ], $perPage);

            return ResponseHelper::paginated(
                collection: PayloadResource::collection($paginator->getCollection()),
                paginator: $paginator,
                message: 'Log telemetri agen AI berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@logs', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil log telemetri AI.', statusCode: 500);
        }
    }

    /**
     * Menampilkan daftar memori konteks jangka panjang agen AI.
     */
    public function memories(Request $request): JsonResponse
    {
        try {
            $scopeType = is_string($request->query('scope_type')) ? $request->query('scope_type') : null;
            $scopeId = $request->query('scope_id') !== null ? (int) $request->query('scope_id') : null;
            $agentKey = is_string($request->query('agent_key')) ? $request->query('agent_key') : null;

            $memories = $this->orchestrator->listMemories($scopeType, $scopeId, $agentKey);

            return ResponseHelper::success(
                data: PayloadResource::collection($memories),
                message: 'Daftar memori konteks AI berhasil diambil.',
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@memories', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal mengambil memori AI.', statusCode: 500);
        }
    }

    /**
     * Memicu pemindaian burnout dan rekomendasi rebalancing beban kerja oleh Analyst Agent.
     */
    public function scanRebalance(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $companyId = (int) ($user?->company_id ?: 1);
            $result = $this->governanceAgents->scanBurnoutAndRecommendRebalance($companyId);

            return ResponseHelper::success(
                data: new PayloadResource($result),
                message: 'Pemindaian beban kerja dan risiko burnout selesai.',
            );
        } catch (\Throwable $exception) {
            Log::error('AiController@scanRebalance', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal menjalankan pemindaian beban kerja.', statusCode: 500);
        }
    }

    /**
     * Menyetujui atau menolak rekomendasi rebalancing beban kerja.
     */
    public function decideRebalance(ReviewWorkloadRecommendationRequest $request, int $recommendationId): JsonResponse
    {
        try {
            $reviewer = $request->user();
            if ($reviewer === null) {
                return ResponseHelper::error(message: 'Sesi tidak valid.', statusCode: 401);
            }

            $decision = (string) $request->validated('decision');
            $updated = $this->governanceAgents->reviewWorkloadRecommendation($recommendationId, $reviewer, $decision);

            return ResponseHelper::success(
                data: new PayloadResource($updated),
                message: 'Keputusan pemerataan beban kerja berhasil diterapkan.',
            );
        } catch (ModelNotFoundException) {
            return ResponseHelper::error(message: 'Rekomendasi beban kerja tidak ditemukan.', statusCode: 404);
        } catch (\Throwable $exception) {
            Log::error('AiController@decideRebalance', ['exception' => $exception]);

            return ResponseHelper::error(message: 'Gagal memproses keputusan beban kerja.', statusCode: 500);
        }
    }
}
