<?php

namespace App\Policies;

use App\Models\Menu;
use App\Models\User;

/**
 * Menus (07:50-54). Managing items counts as updating the menu; activating/deactivating requires menus.publish.
 */
class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('menus.view');
    }

    public function view(User $user, Menu $menu): bool
    {
        return $user->hasPermission('menus.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('menus.create');
    }

    public function update(User $user, Menu $menu): bool
    {
        return $user->hasPermission('menus.update');
    }

    public function publish(User $user, ?Menu $menu = null): bool
    {
        return $user->hasPermission('menus.publish');
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $user->hasPermission('menus.delete');
    }
}
