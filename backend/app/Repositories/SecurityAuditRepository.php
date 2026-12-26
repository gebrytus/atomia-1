<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SecurityAuditLog;
use App\Repositories\Interfaces\SecurityAuditRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SecurityAuditRepository implements SecurityAuditRepositoryInterface
{
    /**
     * Menyimpan satu baris audit keamanan baru yang bersifat immutable.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): SecurityAuditLog
    {
        return SecurityAuditLog::query()->create($attributes);
    }

    /**
     * Mengambil daftar audit keamanan secara berhalaman (paginated) dengan eager-loading actor.
     *
     * @param  array{action?: string|null, actor_user_id?: int|null, entity_type?: string|null}  $filters
     */
    public function paginateLogs(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = SecurityAuditLog::query()
            ->with(['actor:id,name,username,email,role'])
            ->orderByDesc('id');

        if (! empty($filters['action'])) {
            $query->where('action', (string) $filters['action']);
        }

        if (! empty($filters['actor_user_id'])) {
            $query->where('actor_user_id', (int) $filters['actor_user_id']);
        }

        if (! empty($filters['entity_type'])) {
            $query->where('entity_type', (string) $filters['entity_type']);
        }

        return $query->paginate(max(1, min($perPage, 100)));
    }
}
