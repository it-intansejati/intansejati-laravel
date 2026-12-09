<?php

namespace App\Policies;

use App\Models\ProductCategory;
use App\Models\User;

/**
 * The catalogue has no categories.publish permission (07:61-64), so status changes fall under categories.update.
 */
class ProductCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('categories.view');
    }

    public function view(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission('categories.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('categories.create');
    }

    public function update(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission('categories.update');
    }

    public function delete(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission('categories.delete');
    }

    public function restore(User $user, ProductCategory $category): bool
    {
        return $user->hasPermission('categories.delete');
    }

    /**
     * Permanent deletion is not offered in the CMS (it would cascade the product pivot rows).
     */
    public function forceDelete(User $user, ProductCategory $category): bool
    {
        return false;
    }
}
