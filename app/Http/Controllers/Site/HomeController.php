<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ManufacturingSection;
use App\Models\Product;
use App\Services\HomeAdvantages;
use App\Services\HomePartners;
use App\Services\PublicSeo;
use App\Services\SiteSettings;
use Illuminate\Contracts\View\View;

/**
 * Home page built only from published CMS content and owner-entered settings; no hard-coded company claims.
 */
class HomeController extends Controller
{
    public function __invoke(PublicSeo $seo, SiteSettings $settings, HomeAdvantages $advantages, HomePartners $partners): View
    {
        $featuredProducts = Product::query()->published()
            ->where('is_featured', true)
            ->whereHas('categories', fn ($query) => $query->published())
            ->with(['featuredMedia', 'categories' => fn ($query) => $query->published()])
            ->latest('published_at')
            ->limit(8)
            ->get();

        $sections = ManufacturingSection::query()->published()->with('featuredMedia')->orderBy('sort_order')->orderBy('title')->get();

        $articles = Article::query()->published()->whereHas('category')->with('featuredMedia')
            ->latest('published_at')->latest('id')->limit(3)->get();

        return view('site.home', [
            'seo' => $seo->build($seo->siteName(), $settings->get('site_tagline')),
            'tagline' => $settings->get('site_tagline'),
            'featuredProducts' => $featuredProducts,
            'sections' => $sections,
            'articles' => $articles,
            'advantages' => $advantages->forDisplay(),
            'partners' => $partners->forDisplay(),
        ]);
    }
}
