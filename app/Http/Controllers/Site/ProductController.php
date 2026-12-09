<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\PublicSeo;
use App\Support\PublicUrl;
use Illuminate\Contracts\View\View;

class ProductController extends Controller
{
    public function index(PublicSeo $seo): View
    {
        $categories = ProductCategory::query()->published()
            ->whereNull('parent_id')
            ->with(['featuredMedia', 'children' => fn ($query) => $query->published()])
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        $products = Product::query()->published()
            ->whereHas('categories', fn ($query) => $query->published())
            ->with(['featuredMedia', 'categories' => fn ($query) => $query->published()])
            ->orderByDesc('is_featured')->latest('published_at')->latest('id')
            ->paginate(12);

        return view('site.products.index', [
            'seo' => $seo->build('Produk'),
            'categories' => $categories,
            'products' => $products,
        ]);
    }

    public function category(string $categorySlug, PublicSeo $seo): View
    {
        $category = $this->publishedCategory($categorySlug);
        $children = $category->children()->published()->with('featuredMedia')->get();
        $categoryIds = $children->pluck('id')->push($category->id);

        $products = Product::query()->published()
            ->whereHas('categories', fn ($query) => $query->whereIn('product_categories.id', $categoryIds))
            ->with(['featuredMedia', 'categories' => fn ($query) => $query->published()])
            ->orderByDesc('is_featured')->latest('published_at')->latest('id')
            ->paginate(12);

        return view('site.products.category', [
            'seo' => $seo->build($category->name, $category->description, image: $category->featuredMedia),
            'category' => $category,
            'children' => $children,
            'products' => $products,
        ]);
    }

    public function show(string $categorySlug, string $productSlug, PublicSeo $seo): View
    {
        $category = $this->publishedCategory($categorySlug);

        $product = Product::query()->published()
            ->where('slug', $productSlug)
            ->whereHas('categories', fn ($query) => $query->whereKey($category->id))
            ->with([
                'featuredMedia',
                'images.media',
                'specifications',
                'categories' => fn ($query) => $query->published(),
                'seo.ogImage',
            ])
            ->firstOrFail();

        return view('site.products.show', [
            'seo' => $seo->build($product->name, $product->excerpt ?: $product->description, $product, $product->featuredMedia, 'product', PublicUrl::product($product)),
            'category' => $category,
            'product' => $product,
        ]);
    }

    /**
     * A sub-category is only public while its parent is published too.
     */
    private function publishedCategory(string $slug): ProductCategory
    {
        $category = ProductCategory::query()->published()->where('slug', $slug)->with(['featuredMedia', 'parent'])->firstOrFail();

        abort_if($category->parent_id !== null && ($category->parent === null || $category->parent->status->value !== 'published'), 404);

        return $category;
    }
}
