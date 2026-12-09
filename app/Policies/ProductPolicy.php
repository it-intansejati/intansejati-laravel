<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('products.view');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->hasPermission('products.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('products.create');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->hasPermission('products.update');
    }

    /**
     * Any status other than "draft" (and any change of status on an existing product) requires products.publish.
     */
    public function publish(User $user, ?Product $product = null): bool
    {
        return $user->hasPermission('products.publish');
    }

    /**
     * Marking or unmarking a product as featured requires products.feature.
     */
    public function feature(User $user, ?Product $product = null): bool
    {
        return $user->hasPermission('products.feature');
    }

    public function delete(User $user, Product $product): bool
    {
        return $user->hasPermission('products.delete');
    }

    public function restore(User $user, Product $product): bool
    {
        return $user->hasPermission('products.delete');
    }

    /**
     * Permanent deletion is not offered in the CMS (soft delete keeps slug/SKU reserved and RFQ snapshots linked).
     */
    public function forceDelete(User $user, Product $product): bool
    {
        return false;
    }
}
