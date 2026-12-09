<?php

namespace App\Policies;

use App\Models\User;

/**
 * User management (07:39-44). Accounts holding the super_admin role can only be changed by a Super Admin.
 * Business rules that apply to everyone (self-deactivation, last Super Admin) live in UserAccountService.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.view');
    }

    public function create(User $actor): bool
    {
        return $actor->hasPermission('users.create');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.update') && $this->mayTouch($actor, $target);
    }

    public function manageRoles(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.manage_roles') && $this->mayTouch($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.delete') && $this->mayTouch($actor, $target) && ! $actor->is($target);
    }

    public function restore(User $actor, User $target): bool
    {
        return $actor->hasPermission('users.delete') && $this->mayTouch($actor, $target);
    }

    public function forceDelete(User $actor, User $target): bool
    {
        return false;
    }

    private function mayTouch(User $actor, User $target): bool
    {
        return ! $target->isSuperAdmin() || $actor->isSuperAdmin();
    }
}
