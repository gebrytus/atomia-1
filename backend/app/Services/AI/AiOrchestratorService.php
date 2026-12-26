<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Exceptions\NineRouterException;
use App\Models\User;
use App\Repositories\Interfaces\AiRepositoryInterface;
use App\Services\Security\SecurityAuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

class AiOrchestratorService
{
    /**
     * Inisialisasi orchestrator dengan NineRouterClient, AiRepository, dan SecurityAuditLogger.
     */
    public function __construct(
        private readonly NineRouterClient $client,
        private readonly AiRepositoryInterface $aiRepository,
        private readonly ?SecurityAuditLogger $auditLogger = null,
    ) {}

    /**
     * Mengambil daftar konfigurasi 6 agen AI (menggabungkan DB, template prompt aktif, dan default config/ai.php).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAgentConfigurations(): array
    {
        $dbConfigs = collect($this->aiRepository->listAgentConfigs())->keyBy('agent_key');
        /** @var array<string, array<string, mixed>> $defaults */
        $defaults = config('ai.agents', []);
        $resolved = [];

        foreach ($defaults as $agentKey => $default) {
            $override = $dbConfigs->get($agentKey);
            $primaryModel = (string) ($override['primary_model'] ?? $default['primary_model']);
            $activePrompt = $this->aiRepository->findActivePromptTemplate($agentKey);

            $resolved[] = [
                'agent_key' => $agentKey,
                'display_name' => (string) ($override['display_name'] ?? $default['display_name']),
                'primary_model' => $primaryModel,
                'fallback_model' => $override['fallback_model'] ?? $default['fallback_model'],
                'temperature' => (float) ($override['temperature'] ?? $default['temperature']),
                'max_tokens' => (int) ($override['max_tokens'] ?? $default['max_tokens']),
                'native_json_mode' => $this->client->supportsNativeJsonMode($primaryModel),
                'is_active' => (bool) ($override['is_active'] ?? true),
                'active_prompt_version' => $activePrompt !== null ? (int) $activePrompt['version'] : null,
            ];
        }

        return $resolved;
    }

    /**
     * Mengambil ringkasan provider 9Router beserta daftar model yang sudah tersimpan di database.
     *
     * @return array<string, mixed>
     */
    public function getProviderOverview(): array
    {
        $provider = $this->aiRepository->findProviderBySlug('9router');
        $baseUrl = (string) ($provider['base_url'] ?? config('ai.base_url'));
        $models = is_array($provider['available_models'] ?? null) ? $provider['available_models'] : [];

        return [
            'slug' => '9router',
            'name' => (string) ($provider['name'] ?? '9Router Multi-LLM Server'),
            'base_url' => $baseUrl,
            'is_active' => (bool) ($provider['is_active'] ?? true),
            'model_count' => count($models),
            'available_models' => $models,
            'last_synced_at' => $provider['last_synced_at'] ?? null,
        ];
    }

    /**
     * Memperbarui konfigurasi model atau parameter satu agen AI dan mencatat audit keamanan.
     *
     * @param  array{primary_model: string, fallback_model?: string|null, temperature: float, max_tokens: int, is_active?: bool}  $attributes
     * @return array<string, mixed>
     */
    public function updateAgentConfiguration(string $agentKey, array $attributes, User $actor): array
    {
        /** @var array<string, mixed>|null $default */
        $default = config("ai.agents.{$agentKey}");
        if ($default === null) {
            throw new InvalidArgumentException("Agen AI '{$agentKey}' tidak terdaftar.");
        }

        $before = $this->resolveSingleAgent($agentKey);
        $primaryModel = (string) $attributes['primary_model'];

        $updated = $this->aiRepository->upsertAgentConfig($agentKey, [
            'display_name' => (string) ($before['display_name'] ?? $default['display_name']),
            'primary_model' => $primaryModel,
            'fallback_model' => $attributes['fallback_model'] ?? null,
            'temperature' => (float) $attributes['temperature'],
            'max_tokens' => (int) $attributes['max_tokens'],
            'supports_json_mode' => $this->client->supportsNativeJsonMode($primaryModel),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);

        $this->auditLogger?->logConfigChange(
            actor: $actor,
            configDomain: 'ai_agent_config',
            entityId: (int) ($updated['id'] ?? 0),
            beforeState: [
                'agent_key' => $agentKey,
                'primary_model' => $before['primary_model'] ?? null,
                'fallback_model' => $before['fallback_model'] ?? null,
                'temperature' => $before['temperature'] ?? null,
            ],
            afterState: [
                'agent_key' => $agentKey,
                'primary_model' => $updated['primary_model'],
                'fallback_model' => $updated['fallback_model'],
                'temperature' => $updated['temperature'],
            ],
        );

        return array_merge($updated, [
            'native_json_mode' => $this->client->supportsNativeJsonMode($primaryModel),
        ]);
    }

    /**
     * Mengambil riwayat versi prompt dan opsional difilter per agen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPrompts(?string $agentKey = null): array
    {
        return $this->aiRepository->listPromptTemplates($agentKey);
    }

    /**
     * Menyimpan versi baru template prompt sebuah agen dan mencatat audit keamanan.
     *
     * @return array<string, mixed>
     */
    public function createPromptVersion(
        string $agentKey,
        string $systemPrompt,
        string $userPromptTemplate,
        User $actor,
        bool $activate = true,
    ): array {
        if (config("ai.agents.{$agentKey}") === null) {
            throw new InvalidArgumentException("Agen AI '{$agentKey}' tidak terdaftar.");
        }

        $previous = $this->aiRepository->findActivePromptTemplate($agentKey);
        $created = $this->aiRepository->createPromptTemplateVersion(
            agentKey: $agentKey,
            systemPrompt: $systemPrompt,
            userPromptTemplate: $userPromptTemplate,
            createdBy: (int) $actor->getKey(),
            activate: $activate,
        );

        $this->auditLogger?->logConfigChange(
            actor: $actor,
            configDomain: 'ai_prompt_template',
            entityId: (int) $created['id'],
            beforeState: $previous !== null ? ['version' => $previous['version']] : null,
            afterState: [
                'agent_key' => $agentKey,
                'version' => $created['version'],
                'is_active' => (bool) $created['is_active'],
            ],
        );

        return $created;
    }

    /**
     * Mengaktifkan versi prompt tertentu (rollback / promote) dan mencatat audit keamanan.
     *
     * @return array<string, mixed>
     */
    public function activatePromptVersion(int $promptId, User $actor): array
    {
        $activated = $this->aiRepository->activatePromptTemplate($promptId);

        $this->auditLogger?->logConfigChange(
            actor: $actor,
            configDomain: 'ai_prompt_activate',
            entityId: $promptId,
            beforeState: null,
            afterState: [
                'agent_key' => $activated['agent_key'],
                'version' => $activated['version'],
            ],
        );

        return $activated;
    }

    /**
     * Mengambil log telemetri eksekusi AI secara berhalaman.
     *
     * @param  array{agent_key?: string|null, status?: string|null}  $filters
     */
    public function listLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->aiRepository->paginateExecutionLogs($filters, $perPage);
    }

    /**
     * Mengambil daftar memori konteks AI jangka panjang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listMemories(?string $scopeType = null, ?int $scopeId = null, ?string $agentKey = null): array
    {
        return $this->aiRepository->listMemories($scopeType, $scopeId, $agentKey);
    }

    /**
     * Menyimpan memori konteks jangka panjang agen AI.
     */
    public function rememberContext(
        string $scopeType,
        int $scopeId,
        string $agentKey,
        string $summary,
        float $importanceScore = 1.0,
    ): int {
        return $this->aiRepository->upsertMemory($scopeType, $scopeId, $agentKey, $summary, $importanceScore);
    }

    /**
     * Menyinkronkan daftar model aktif dari 9Router ke tabel ai_providers.
     *
     * @return array{provider: string, base_url: string, model_count: int, models: array<int, string>}
     *
     * @throws NineRouterException Jika server 9Router gagal diakses.
     */
    public function syncProviderCatalog(): array
    {
        $baseUrl = (string) config('ai.base_url');
        $rawModels = $this->client->fetchModels($baseUrl);

        $modelIds = array_values(array_filter(array_map(
            static fn (array $item): string => (string) ($item['id'] ?? ''),
            $rawModels,
        )));

        $this->aiRepository->syncProviderCatalog('9router', $baseUrl, $modelIds);

        return [
            'provider' => '9router',
            'base_url' => $baseUrl,
            'model_count' => count($modelIds),
            'models' => $modelIds,
        ];
    }

    /**
     * Menjalankan agen AI dengan ekspektasi output JSON terstruktur dan retry otomatis ke fallback model.
     *
     * @param  array<int, string>  $requiredKeys
     * @return array{data: array<string, mixed>, model_used: string, used_fallback: bool, latency_ms: int}
     *
     * @throws NineRouterException Jika primary dan fallback model sama-sama gagal atau JSON tidak valid.
     */
    public function runJsonAgent(
        string $agentKey,
        string $systemPrompt,
        string $userPrompt,
        array $requiredKeys = [],
    ): array {
        $config = $this->resolveSingleAgent($agentKey);
        $activePrompt = $this->aiRepository->findActivePromptTemplate($agentKey);

        $models = array_values(array_filter([
            (string) $config['primary_model'],
            isset($config['fallback_model']) ? (string) $config['fallback_model'] : null,
        ]));

        $combinedSystemPrompt = $activePrompt !== null
            ? trim((string) $activePrompt['system_prompt'])."\n\n".trim($systemPrompt)
            : trim($systemPrompt);

        $strictSystemPrompt = $combinedSystemPrompt
            ."\n\nBALAS HANYA DENGAN 1 OBJEK JSON VALID tanpa teks pembuka, penjelasan, atau markdown.";

        $lastException = null;

        foreach ($models as $index => $model) {
            $usedFallback = $index > 0;
            $startedAt = hrtime(true);

            try {
                $result = $this->client->chatCompletion(
                    model: $model,
                    messages: [
                        ['role' => 'system', 'content' => $strictSystemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    options: [
                        'temperature' => (float) $config['temperature'],
                        'max_tokens' => (int) $config['max_tokens'],
                        'expect_json' => true,
                    ],
                );

                $decoded = $this->extractJsonObject($result['content']);
                $this->assertRequiredKeys($decoded, $requiredKeys);

                $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
                $this->aiRepository->recordExecutionLog([
                    'agent_key' => $agentKey,
                    'model_used' => $model,
                    'used_fallback' => $usedFallback,
                    'status' => 'success',
                    'latency_ms' => $latencyMs,
                    'prompt_tokens' => $result['prompt_tokens'],
                    'completion_tokens' => $result['completion_tokens'],
                    'metadata' => [
                        'prompt_version' => $activePrompt['version'] ?? 1,
                    ],
                ]);

                return [
                    'data' => $decoded,
                    'model_used' => $model,
                    'used_fallback' => $usedFallback,
                    'latency_ms' => $latencyMs,
                ];
            } catch (\Throwable $exception) {
                $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);
                $lastException = $exception;

                $this->aiRepository->recordExecutionLog([
                    'agent_key' => $agentKey,
                    'model_used' => $model,
                    'used_fallback' => $usedFallback,
                    'status' => 'failed',
                    'latency_ms' => $latencyMs,
                    'error_message' => $exception->getMessage(),
                ]);
            }
        }

        throw new NineRouterException(
            "Semua model untuk agen {$agentKey} gagal: ".($lastException?->getMessage() ?? 'Unknown error'),
            502,
        );
    }

    /**
     * Menjalankan agen JSON dengan graceful degradation apabila koneksi eksternal 9Router tidak aktif/gagal.
     *
     * @param  array<int, string>  $requiredKeys
     * @param  callable(): array<string, mixed>  $fallbackFactory
     * @return array{data: array<string, mixed>, model_used: string, used_fallback: bool, latency_ms: int}
     */
    public function runJsonAgentGracefully(
        string $agentKey,
        string $systemPrompt,
        string $userPrompt,
        array $requiredKeys,
        callable $fallbackFactory,
    ): array {
        $apiKey = trim((string) config('ai.api_key', ''));

        if ($apiKey !== '') {
            try {
                return $this->runJsonAgent($agentKey, $systemPrompt, $userPrompt, $requiredKeys);
            } catch (NineRouterException) {
                // Graceful degradation sesuai AGENTS.md §2.5 saat server LLM eksternal tidak terjangkau.
            }
        }

        $startedAt = hrtime(true);
        /** @var array<string, mixed> $fallbackData */
        $fallbackData = $fallbackFactory();
        $latencyMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);

        $this->aiRepository->recordExecutionLog([
            'agent_key' => $agentKey,
            'model_used' => 'deterministic-domain-fallback',
            'used_fallback' => true,
            'status' => 'degraded_fallback',
            'latency_ms' => $latencyMs,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'metadata' => ['reason' => $apiKey === '' ? 'missing_api_key' : 'upstream_unreachable'],
        ]);

        return [
            'data' => $fallbackData,
            'model_used' => 'deterministic-domain-fallback',
            'used_fallback' => true,
            'latency_ms' => $latencyMs,
        ];
    }

    /**
     * Mengambil konfigurasi satu agen dari DB atau default config.
     *
     * @return array<string, mixed>
     *
     * @throws NineRouterException Jika agentKey tidak terdaftar.
     */
    private function resolveSingleAgent(string $agentKey): array
    {
        $dbConfig = $this->aiRepository->findAgentConfig($agentKey);
        /** @var array<string, mixed>|null $default */
        $default = config("ai.agents.{$agentKey}");

        if ($dbConfig === null && $default === null) {
            throw new NineRouterException("Konfigurasi agen '{$agentKey}' tidak ditemukan.", 404);
        }

        return array_merge($default ?? [], $dbConfig ?? []);
    }

    /**
     * Mengekstrak objek JSON valid dari respons mentah LLM (termasuk jika dibungkus fence markdown).
     *
     * @return array<string, mixed>
     *
     * @throws NineRouterException Jika teks tidak mengandung objek JSON valid.
     */
    private function extractJsonObject(string $rawContent): array
    {
        $trimmed = trim($rawContent);

        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $trimmed, $matches) === 1) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);

        if (! is_array($decoded)) {
            $firstBrace = strpos($trimmed, '{');
            $lastBrace = strrpos($trimmed, '}');

            if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
                $candidate = substr($trimmed, $firstBrace, ($lastBrace - $firstBrace) + 1);
                $decoded = json_decode($candidate, true);
            }
        }

        if (! is_array($decoded)) {
            throw new NineRouterException('Respons model tidak berupa objek JSON yang valid.', 502);
        }

        return $decoded;
    }

    /**
     * Memastikan seluruh kunci wajib ada pada payload JSON dari model.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, string>  $requiredKeys
     *
     * @throws NineRouterException Jika ada key wajib yang tidak ada.
     */
    private function assertRequiredKeys(array $payload, array $requiredKeys): void
    {
        foreach ($requiredKeys as $key) {
            if (! array_key_exists($key, $payload)) {
                throw new NineRouterException("Output JSON AI tidak memiliki field wajib '{$key}'.", 502);
            }
        }
    }
}
