<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Repositories\Interfaces\AiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AiRepository implements AiRepositoryInterface
{
    /**
     * Mengambil konfigurasi agen tertentu dari tabel ai_agent_configs.
     *
     * @return array<string, mixed>|null
     */
    public function findAgentConfig(string $agentKey): ?array
    {
        if (! Schema::hasTable('ai_agent_configs')) {
            return null;
        }

        $row = DB::table('ai_agent_configs')
            ->where('agent_key', $agentKey)
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Mengambil seluruh konfigurasi agen dari tabel ai_agent_configs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAgentConfigs(): array
    {
        if (! Schema::hasTable('ai_agent_configs')) {
            return [];
        }

        return DB::table('ai_agent_configs')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * Memperbarui atau membuat konfigurasi satu agen AI di database.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function upsertAgentConfig(string $agentKey, array $attributes): array
    {
        $now = now();
        $providerId = DB::table('ai_providers')->where('slug', '9router')->value('id');
        $exists = DB::table('ai_agent_configs')->where('agent_key', $agentKey)->exists();

        $payload = [
            'ai_provider_id' => $providerId !== null ? (int) $providerId : null,
            'display_name' => (string) $attributes['display_name'],
            'primary_model' => (string) $attributes['primary_model'],
            'fallback_model' => $attributes['fallback_model'] ?? null,
            'temperature' => (float) $attributes['temperature'],
            'max_tokens' => (int) $attributes['max_tokens'],
            'supports_json_mode' => (bool) ($attributes['supports_json_mode'] ?? false),
            'is_active' => (bool) ($attributes['is_active'] ?? true),
            'updated_at' => $now,
        ];

        if ($exists) {
            DB::table('ai_agent_configs')->where('agent_key', $agentKey)->update($payload);
        } else {
            DB::table('ai_agent_configs')->insert(array_merge($payload, [
                'agent_key' => $agentKey,
                'created_at' => $now,
            ]));
        }

        return (array) DB::table('ai_agent_configs')->where('agent_key', $agentKey)->first();
    }

    /**
     * Mengambil detail provider AI berdasarkan slug.
     *
     * @return array<string, mixed>|null
     */
    public function findProviderBySlug(string $slug): ?array
    {
        if (! Schema::hasTable('ai_providers')) {
            return null;
        }

        $row = DB::table('ai_providers')->where('slug', $slug)->first();
        if ($row === null) {
            return null;
        }

        $data = (array) $row;
        $decodedModels = is_string($data['available_models'] ?? null)
            ? json_decode($data['available_models'], true)
            : [];
        $data['available_models'] = is_array($decodedModels) ? $decodedModels : [];

        return $data;
    }

    /**
     * Menyimpan hasil sinkronisasi daftar model ke tabel ai_providers.
     *
     * @param  array<int, string>  $modelIds
     */
    public function syncProviderCatalog(string $slug, string $baseUrl, array $modelIds): void
    {
        if (! Schema::hasTable('ai_providers')) {
            return;
        }

        $now = now();
        $exists = DB::table('ai_providers')->where('slug', $slug)->exists();

        $payload = [
            'name' => '9Router Multi-LLM Server',
            'base_url' => $baseUrl,
            'api_key_env_var' => 'NINEROUTER_API_KEY',
            'available_models' => json_encode($modelIds, JSON_THROW_ON_ERROR),
            'is_active' => true,
            'last_synced_at' => $now,
            'updated_at' => $now,
        ];

        if ($exists) {
            DB::table('ai_providers')->where('slug', $slug)->update($payload);

            return;
        }

        DB::table('ai_providers')->insert(array_merge($payload, [
            'slug' => $slug,
            'created_at' => $now,
        ]));
    }

    /**
     * Mengambil template prompt aktif untuk satu agen tertentu.
     *
     * @return array<string, mixed>|null
     */
    public function findActivePromptTemplate(string $agentKey): ?array
    {
        if (! Schema::hasTable('ai_prompt_templates')) {
            return null;
        }

        $row = DB::table('ai_prompt_templates')
            ->where('agent_key', $agentKey)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * Mengambil seluruh daftar riwayat versi prompt.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPromptTemplates(?string $agentKey = null): array
    {
        if (! Schema::hasTable('ai_prompt_templates')) {
            return [];
        }

        $query = DB::table('ai_prompt_templates')
            ->orderBy('agent_key')
            ->orderByDesc('version');

        if ($agentKey !== null && $agentKey !== '') {
            $query->where('agent_key', $agentKey);
        }

        return $query->get()->map(static fn (object $row): array => (array) $row)->all();
    }

    /**
     * Membuat versi prompt baru secara berurutan dan opsional langsung mengaktifkannya.
     *
     * @return array<string, mixed>
     */
    public function createPromptTemplateVersion(
        string $agentKey,
        string $systemPrompt,
        string $userPromptTemplate,
        ?int $createdBy = null,
        bool $activate = true,
    ): array {
        return DB::transaction(function () use ($agentKey, $systemPrompt, $userPromptTemplate, $createdBy, $activate): array {
            $latestVersion = (int) (DB::table('ai_prompt_templates')
                ->where('agent_key', $agentKey)
                ->max('version') ?? 0);

            $nextVersion = $latestVersion + 1;
            $now = now();

            if ($activate) {
                DB::table('ai_prompt_templates')
                    ->where('agent_key', $agentKey)
                    ->update(['is_active' => false, 'updated_at' => $now]);
            }

            $id = DB::table('ai_prompt_templates')->insertGetId([
                'agent_key' => $agentKey,
                'version' => $nextVersion,
                'system_prompt' => $systemPrompt,
                'user_prompt_template' => $userPromptTemplate,
                'is_active' => $activate,
                'created_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (array) DB::table('ai_prompt_templates')->where('id', $id)->first();
        });
    }

    /**
     * Mengaktifkan satu versi prompt tertentu sebagai versi produksi agen tersebut.
     *
     * @return array<string, mixed>
     */
    public function activatePromptTemplate(int $promptId): array
    {
        return DB::transaction(function () use ($promptId): array {
            $target = DB::table('ai_prompt_templates')->where('id', $promptId)->first();
            if ($target === null) {
                throw new ModelNotFoundException('Versi template prompt tidak ditemukan.');
            }

            $now = now();
            DB::table('ai_prompt_templates')
                ->where('agent_key', $target->agent_key)
                ->update(['is_active' => false, 'updated_at' => $now]);

            DB::table('ai_prompt_templates')
                ->where('id', $promptId)
                ->update(['is_active' => true, 'updated_at' => $now]);

            return (array) DB::table('ai_prompt_templates')->where('id', $promptId)->first();
        });
    }

    /**
     * Mencatat hasil eksekusi agen AI ke tabel ai_agent_logs.
     *
     * @param  array<string, mixed>  $logData
     */
    public function recordExecutionLog(array $logData): void
    {
        if (! Schema::hasTable('ai_agent_logs')) {
            return;
        }

        DB::table('ai_agent_logs')->insert([
            'agent_key' => (string) $logData['agent_key'],
            'model_used' => (string) $logData['model_used'],
            'used_fallback' => (bool) ($logData['used_fallback'] ?? false),
            'status' => (string) $logData['status'],
            'latency_ms' => (int) ($logData['latency_ms'] ?? 0),
            'prompt_tokens' => (int) ($logData['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($logData['completion_tokens'] ?? 0),
            'error_message' => $logData['error_message'] ?? null,
            'metadata_json' => isset($logData['metadata'])
                ? json_encode($logData['metadata'], JSON_THROW_ON_ERROR)
                : null,
            'created_at' => now(),
        ]);
    }

    /**
     * Mengambil daftar log telemetri eksekusi AI secara berhalaman (paginated).
     *
     * @param  array{agent_key?: string|null, status?: string|null}  $filters
     */
    public function paginateExecutionLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = DB::table('ai_agent_logs')->orderByDesc('id');

        if (! empty($filters['agent_key'])) {
            $query->where('agent_key', (string) $filters['agent_key']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        return $query->paginate(max(1, min($perPage, 100)));
    }

    /**
     * Menyimpan atau memperbarui memori konteks jangka panjang agen AI.
     */
    public function upsertMemory(
        string $scopeType,
        int $scopeId,
        string $agentKey,
        string $summary,
        float $importanceScore = 1.0,
    ): int {
        $now = now();
        $existingId = DB::table('ai_agent_memories')
            ->where('scope_type', $scopeType)
            ->where('scope_id', $scopeId)
            ->where('agent_key', $agentKey)
            ->value('id');

        if ($existingId !== null) {
            DB::table('ai_agent_memories')
                ->where('id', (int) $existingId)
                ->update([
                    'memory_summary' => $summary,
                    'importance_score' => $importanceScore,
                    'updated_at' => $now,
                ]);

            return (int) $existingId;
        }

        return (int) DB::table('ai_agent_memories')->insertGetId([
            'scope_type' => $scopeType,
            'scope_id' => $scopeId,
            'agent_key' => $agentKey,
            'memory_summary' => $summary,
            'importance_score' => $importanceScore,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Mengambil daftar memori konteks AI berdasarkan filter scope dan agen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listMemories(?string $scopeType = null, ?int $scopeId = null, ?string $agentKey = null): array
    {
        if (! Schema::hasTable('ai_agent_memories')) {
            return [];
        }

        $query = DB::table('ai_agent_memories')->orderByDesc('updated_at');

        if ($scopeType !== null && $scopeType !== '') {
            $query->where('scope_type', $scopeType);
        }

        if ($scopeId !== null) {
            $query->where('scope_id', $scopeId);
        }

        if ($agentKey !== null && $agentKey !== '') {
            $query->where('agent_key', $agentKey);
        }

        return $query->limit(50)->get()->map(static fn (object $row): array => (array) $row)->all();
    }
}
