<?php

declare(strict_types=1);

namespace App\Repositories\Interfaces;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

interface RbacRepositoryInterface
{
    /**
     * Mengambil seluruh role beserta relasi permissions-nya secara eager-loaded.
     *
     * @return Collection<int, Role>
     */
    public function listRolesWithPermissions(): Collection;

    /**
     * Mengambil seluruh master permissions terurut per modul.
     *
     * @return Collection<int, Permission>
     */
    public function listPermissions(): Collection;

    /**
     * Mencari satu role beserta permissions-nya berdasarkan ID.
     */
    public function findRoleWithPermissions(int $roleId): Role;

    /**
     * Mengambil daftar ID permission berdasarkan daftar slug yang valid.
     *
     * @param  array<int, string>  $slugs
     * @return array<int, int>
     */
    public function resolvePermissionIdsBySlugs(array $slugs): array;

    /**
     * Menyinkronkan daftar ID permission ke sebuah role.
     *
     * @param  array<int, int>  $permissionIds
     */
    public function syncRolePermissions(Role $role, array $permissionIds): Role;
}
