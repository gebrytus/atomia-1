<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AiRepositoryInterface
{
    /**
     * Mengambil konfigurasi agen AI dari database bila tersedia.
     *
     * @return array<string, mixed>|null
     */
    public function findAgentConfig(string $agentKey): ?array;

    /**
     * Mengambil seluruh daftar konfigurasi agen dari database.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAgentConfigs(): array;

    /**
     * Memperbarui konfigurasi model, temperatur, atau status satu agen AI.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function upsertAgentConfig(string $agentKey, array $attributes): array;

    /**
     * Mengambil detail provider AI utama beserta katalog model yang tersinkron.
     *
     * @return array<string, mixed>|null
     */
    public function findProviderBySlug(string $slug): ?array;

    /**
     * Menyimpan atau memperbarui katalog model provider 9Router di database.
     *
     * @param  array<int, string>  $modelIds
     */
    public function syncProviderCatalog(string $slug, string $baseUrl, array $modelIds): void;

    /**
     * Mengambil template prompt yang sedang aktif untuk satu agen.
     *
     * @return array<string, mixed>|null
     */
    public function findActivePromptTemplate(string $agentKey): ?array;

    /**
     * Mengambil riwayat versi template prompt (opsional difilter per agen).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPromptTemplates(?string $agentKey = null): array;

    /**
     * Membuat versi baru template prompt dan opsional langsung mengaktifkannya.
     *
     * @return array<string, mixed>
     */
    public function createPromptTemplateVersion(
        string $agentKey,
        string $systemPrompt,
        string $userPromptTemplate,
        ?int $createdBy = null,
        bool $activate = true,
    ): array;

    /**
     * Mengaktifkan satu versi prompt tertentu dan menonaktifkan versi lain pada agen yang sama.
     *
     * @return array<string, mixed>
     */
    public function activatePromptTemplate(int $promptId): array;

    /**
     * Mencatat telemetri eksekusi agen AI ke tabel ai_agent_logs.
     *
     * @param  array<string, mixed>  $logData
     */
    public function recordExecutionLog(array $logData): void;

    /**
     * Mengambil daftar log telemetri eksekusi AI secara berhalaman (paginated).
     *
     * @param  array{agent_key?: string|null, status?: string|null}  $filters
     */
    public function paginateExecutionLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * Menyimpan atau memperbarui memori konteks jangka panjang agen AI.
     */
    public function upsertMemory(
        string $scopeType,
        int $scopeId,
        string $agentKey,
        string $summary,
        float $importanceScore = 1.0,
    ): int;

    /**
     * Mengambil daftar memori konteks AI berdasarkan filter scope dan agen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listMemories(?string $scopeType = null, ?int $scopeId = null, ?string $agentKey = null): array;
}
