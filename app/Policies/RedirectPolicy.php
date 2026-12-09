<?php

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;

class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('redirects.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('redirects.create');
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->hasPermission('redirects.update');
    }

    /**
     * Redirects have no soft delete (P2); deactivating via is_active is the reversible option.
     */
    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->hasPermission('redirects.delete');
    }
}
