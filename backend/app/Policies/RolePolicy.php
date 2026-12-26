<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    /**
     * Mengizinkan melihat daftar peran hanya bagi pemilik izin manage_rbac.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('manage_rbac');
    }

    /**
     * Mengizinkan pembaruan matriks izin peran bagi pemilik izin manage_rbac.
     */
    public function update(User $actor, Role $role): bool
    {
        return $actor->hasPermission('manage_rbac');
    }
}
