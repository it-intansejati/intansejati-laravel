<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Gallery;
use App\Models\ManufacturingSection;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\PublicUrl;
use Illuminate\Http\Response;

/**
 * sitemap.xml of published, indexable content. Items whose SEO robots contains "noindex" are left out.
 */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('products.index'), 'lastmod' => null],
            ['loc' => route('manufacturing.index'), 'lastmod' => null],
            ['loc' => route('news.index'), 'lastmod' => null],
            ['loc' => route('gallery.index'), 'lastmod' => null],
            ['loc' => route('contact'), 'lastmod' => null],
        ]);

        $indexable = fn ($query) => $query->whereDoesntHave('seo', fn ($seo) => $seo->where('robots', 'like', 'noindex%'));

        foreach (Page::query()->published()->tap($indexable)->get(['id', 'slug', 'updated_at']) as $page) {
            $urls->push(['loc' => route('page.show', $page->slug), 'lastmod' => $page->updated_at]);
        }
        foreach (ProductCategory::query()->published()->with('parent')->get(['id', 'parent_id', 'slug', 'updated_at']) as $category) {
            if ($category->parent_id === null || $category->parent?->status->value === 'published') {
                $urls->push(['loc' => route('products.category', $category->slug), 'lastmod' => $category->updated_at]);
            }
        }
        foreach (Product::query()->published()->tap($indexable)->with(['categories' => fn ($query) => $query->published()])->get(['id', 'slug', 'updated_at']) as $product) {
            if (($url = PublicUrl::product($product)) !== null) {
                $urls->push(['loc' => $url, 'lastmod' => $product->updated_at]);
            }
        }
        foreach (ManufacturingSection::query()->published()->get(['id', 'slug', 'updated_at']) as $section) {
            $urls->push(['loc' => route('manufacturing.show', $section->slug), 'lastmod' => $section->updated_at]);
        }
        foreach (Article::query()->published()->whereHas('category')->tap($indexable)->get(['id', 'slug', 'updated_at']) as $article) {
            $urls->push(['loc' => route('news.show', $article->slug), 'lastmod' => $article->updated_at]);
        }
        foreach (Gallery::query()->published()->tap($indexable)->get(['id', 'slug', 'updated_at']) as $gallery) {
            $urls->push(['loc' => route('gallery.show', $gallery->slug), 'lastmod' => $gallery->updated_at]);
        }

        return response()->view('site.sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
