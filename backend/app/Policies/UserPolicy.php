<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Allow viewing self or users when actor has RBAC management permission.
     */
    public function view(User $actor, User $subject): bool
    {
        return $actor->is($subject) || $actor->hasPermission('manage_rbac');
    }

    /**
     * Allow user updates only to actors granted RBAC management permission.
     */
    public function update(User $actor, User $subject): bool
    {
        return $actor->hasPermission('manage_rbac');
    }

    /**
     * Allow role assignment only to actors granted RBAC management permission.
     */
    public function assignRole(User $actor, User $subject): bool
    {
        return $actor->hasPermission('manage_rbac');
    }
}
