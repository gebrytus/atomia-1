<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Permission;
use App\Models\Role;
use App\Repositories\Interfaces\RbacRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class RbacRepository implements RbacRepositoryInterface
{
    /**
     * Mengambil seluruh role beserta relasi permissions-nya secara eager-loaded.
     *
     * @return Collection<int, Role>
     */
    public function listRolesWithPermissions(): Collection
    {
        return Role::query()
            ->with(['permissions' => static fn ($query) => $query->orderBy('module')->orderBy('slug')])
            ->orderBy('id')
            ->get();
    }

    /**
     * Mengambil seluruh master permissions terurut per modul.
     *
     * @return Collection<int, Permission>
     */
    public function listPermissions(): Collection
    {
        return Permission::query()
            ->orderBy('module')
            ->orderBy('slug')
            ->get();
    }

    /**
     * Mencari satu role beserta permissions-nya berdasarkan ID.
     */
    public function findRoleWithPermissions(int $roleId): Role
    {
        return Role::query()
            ->with(['permissions' => static fn ($query) => $query->orderBy('module')->orderBy('slug')])
            ->findOrFail($roleId);
    }

    /**
     * Mengambil daftar ID permission berdasarkan daftar slug yang valid.
     *
     * @param  array<int, string>  $slugs
     * @return array<int, int>
     */
    public function resolvePermissionIdsBySlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        return Permission::query()
            ->whereIn('slug', $slugs)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Menyinkronkan daftar ID permission ke sebuah role.
     *
     * @param  array<int, int>  $permissionIds
     */
    public function syncRolePermissions(Role $role, array $permissionIds): Role
    {
        $role->permissions()->sync($permissionIds);

        return $role->load(['permissions' => static fn ($query) => $query->orderBy('module')->orderBy('slug')]);
    }
}
