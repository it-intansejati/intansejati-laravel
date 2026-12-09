<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductCategory;

/**
 * Canonical public URLs that depend on relations (03:7-9).
 */
final class PublicUrl
{
    /**
     * The product's primary category: its first published category by sort order, then name.
     */
    public static function primaryCategory(Product $product): ?ProductCategory
    {
        $categories = $product->relationLoaded('categories')
            ? $product->categories
            : $product->categories()->get();

        return $categories
            ->filter(fn (ProductCategory $category): bool => $category->status->value === 'published' && ! $category->trashed())
            ->sortBy([['sort_order', 'asc'], ['name', 'asc']])
            ->first();
    }

    /**
     * Null when the product has no published category (it is then not reachable on the public site).
     */
    public static function product(Product $product): ?string
    {
        $category = self::primaryCategory($product);

        return $category === null ? null : route('products.show', [$category->slug, $product->slug]);
    }
}
