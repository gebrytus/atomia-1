<?php

declare(strict_types=1);

namespace App\Services\Security;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Repositories\Interfaces\RbacRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RbacService
{
    /**
     * Inisialisasi RbacService dengan repository RBAC dan SecurityAuditLogger.
     */
    public function __construct(
        private readonly RbacRepositoryInterface $rbacRepository,
        private readonly SecurityAuditLogger $auditLogger,
    ) {}

    /**
     * Mengambil daftar seluruh peran beserta izinnya.
     *
     * @return Collection<int, Role>
     */
    public function listRoles(): Collection
    {
        return $this->rbacRepository->listRolesWithPermissions();
    }

    /**
     * Mengambil seluruh katalog permission granular sistem.
     *
     * @return Collection<int, Permission>
     */
    public function listPermissions(): Collection
    {
        return $this->rbacRepository->listPermissions();
    }

    /**
     * Memperbarui daftar permission sebuah role secara atomik dan mencatatnya ke security_audit_logs.
     *
     * @param  array<int, string>  $permissionSlugs
     *
     * @throws InvalidArgumentException Jika mencoba mencabut izin manage_rbac dari super_admin.
     */
    public function updateRolePermissions(
        int $roleId,
        array $permissionSlugs,
        User $actor,
        ?Request $request = null,
    ): Role {
        $role = $this->rbacRepository->findRoleWithPermissions($roleId);

        if ($role->slug === 'super_admin' && ! in_array('manage_rbac', $permissionSlugs, true)) {
            throw new InvalidArgumentException('Peran Super Admin wajib mempertahankan izin manage_rbac agar sistem tidak terkunci.');
        }

        $beforePermissions = $role->permissions->pluck('slug')->values()->all();
        $permissionIds = $this->rbacRepository->resolvePermissionIdsBySlugs($permissionSlugs);

        return DB::transaction(function () use ($role, $permissionIds, $beforePermissions, $actor, $request): Role {
            $updatedRole = $this->rbacRepository->syncRolePermissions($role, $permissionIds);
            $afterPermissions = $updatedRole->permissions->pluck('slug')->values()->all();

            $this->auditLogger->logConfigChange(
                actor: $actor,
                configDomain: 'rbac_role_permissions',
                entityId: (int) $updatedRole->getKey(),
                beforeState: [
                    'role_slug' => $updatedRole->slug,
                    'permissions' => $beforePermissions,
                ],
                afterState: [
                    'role_slug' => $updatedRole->slug,
                    'permissions' => $afterPermissions,
                ],
                request: $request,
            );

            return $updatedRole;
        });
    }
}
