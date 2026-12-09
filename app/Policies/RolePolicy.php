<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

/**
 * The seven roles are final (07:12-20): no role is created or deleted from the UI.
 * Permissions of a role may be edited, except the super_admin role (it bypasses permissions anyway),
 * and nobody but a Super Admin may edit a role they hold themselves (prevents self-escalation).
 */
class RolePolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('roles.view');
    }

    public function view(User $actor, Role $role): bool
    {
        return $actor->hasPermission('roles.view');
    }

    public function managePermissions(User $actor, Role $role): bool
    {
        if ($role->slug === Role::SUPER_ADMIN || ! $actor->hasPermission('roles.manage_permissions')) {
            return false;
        }

        return $actor->isSuperAdmin() || ! $actor->hasRole($role->slug);
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, Role $role): bool
    {
        return false;
    }

    public function delete(User $actor, Role $role): bool
    {
        return false;
    }
}
