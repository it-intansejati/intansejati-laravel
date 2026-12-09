<?php

namespace App\Policies;

use App\Models\Gallery;
use App\Models\User;

class GalleryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('galleries.view');
    }

    public function view(User $user, Gallery $gallery): bool
    {
        return $user->hasPermission('galleries.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('galleries.create');
    }

    public function update(User $user, Gallery $gallery): bool
    {
        return $user->hasPermission('galleries.update');
    }

    /**
     * Any status other than "draft" (and any change of status on an existing gallery) requires galleries.publish.
     */
    public function publish(User $user, ?Gallery $gallery = null): bool
    {
        return $user->hasPermission('galleries.publish');
    }

    public function delete(User $user, Gallery $gallery): bool
    {
        return $user->hasPermission('galleries.delete');
    }

    public function restore(User $user, Gallery $gallery): bool
    {
        return $user->hasPermission('galleries.delete');
    }

    /**
     * Permanent deletion is not offered in the CMS (soft delete keeps the slug reserved).
     */
    public function forceDelete(User $user, Gallery $gallery): bool
    {
        return false;
    }
}
