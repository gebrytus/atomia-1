<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\SecurityAuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SecurityAuditRepositoryInterface
{
    /**
     * Menyimpan satu baris audit keamanan baru yang bersifat immutable.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SecurityAuditLog;

    /**
     * Mengambil daftar audit keamanan secara berhalaman (paginated) dengan filter opsional.
     *
     * @param  array{action?: string|null, actor_user_id?: int|null, entity_type?: string|null}  $filters
     */
    public function paginateLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator;
}
