<?php

namespace App\Policies;

use App\Models\ManufacturingSection;
use App\Models\User;

/**
 * Manufacturing sections and items share the manufacturing.* permissions (07:65-69).
 */
class ManufacturingSectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manufacturing.view');
    }

    public function view(User $user, ManufacturingSection $section): bool
    {
        return $user->hasPermission('manufacturing.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('manufacturing.create');
    }

    public function update(User $user, ManufacturingSection $section): bool
    {
        return $user->hasPermission('manufacturing.update');
    }

    /**
     * Any status other than "draft" (and any change of status on an existing record) requires manufacturing.publish.
     */
    public function publish(User $user, ?ManufacturingSection $section = null): bool
    {
        return $user->hasPermission('manufacturing.publish');
    }

    public function delete(User $user, ManufacturingSection $section): bool
    {
        return $user->hasPermission('manufacturing.delete');
    }

    public function restore(User $user, ManufacturingSection $section): bool
    {
        return $user->hasPermission('manufacturing.delete');
    }

    /**
     * Permanent deletion is not offered in the CMS (it would cascade items and media links).
     */
    public function forceDelete(User $user, ManufacturingSection $section): bool
    {
        return false;
    }
}
