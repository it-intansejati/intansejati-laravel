<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('pages.view');
    }

    public function view(User $user, Page $page): bool
    {
        return $user->hasPermission('pages.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('pages.create');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->hasPermission('pages.update');
    }

    /**
     * Any status other than "draft" (and any change of status on an existing page) requires pages.publish.
     */
    public function publish(User $user, ?Page $page = null): bool
    {
        return $user->hasPermission('pages.publish');
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->hasPermission('pages.delete');
    }

    public function restore(User $user, Page $page): bool
    {
        return $user->hasPermission('pages.delete');
    }

    /**
     * Permanent deletion is not offered in the CMS (soft delete keeps the slug reserved and history intact).
     */
    public function forceDelete(User $user, Page $page): bool
    {
        return false;
    }
}
