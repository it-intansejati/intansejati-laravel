<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Gallery;
use App\Models\ManufacturingSection;
use App\Models\Page;
use App\Services\PublicSeo;
use App\Services\SiteSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Read-only public pages for manufacturing, news, galleries, static pages and contact information.
 * Only published (and, where relevant, non-scheduled) content is reachable; everything else is a 404.
 */
class ContentController extends Controller
{
    public function manufacturing(PublicSeo $seo): View
    {
        $sections = ManufacturingSection::query()->published()
            ->with(['featuredMedia', 'items' => fn ($query) => $query->published()])
            ->orderBy('sort_order')->orderBy('title')
            ->get();

        return view('site.manufacturing.index', ['seo' => $seo->build('Manufaktur'), 'sections' => $sections]);
    }

    public function manufacturingSection(string $slug, PublicSeo $seo): View
    {
        $section = ManufacturingSection::query()->published()->where('slug', $slug)
            ->with(['featuredMedia', 'items' => fn ($query) => $query->published()->with('media')])
            ->firstOrFail();

        return view('site.manufacturing.show', [
            'seo' => $seo->build($section->title, $section->description, image: $section->featuredMedia),
            'section' => $section,
        ]);
    }

    public function news(Request $request, PublicSeo $seo): View
    {
        $categories = ArticleCategory::query()->where('status', ArticleCategory::STATUS_ACTIVE)
            ->whereHas('articles', fn ($query) => $query->published())
            ->orderBy('sort_order')->orderBy('name')->get();
        $activeCategory = $categories->firstWhere('slug', (string) $request->query('kategori'));

        $articles = Article::query()->published()
            ->whereHas('category')
            ->when($activeCategory !== null, fn ($query) => $query->where('article_category_id', $activeCategory->id))
            ->with(['featuredMedia', 'category'])
            ->latest('published_at')->latest('id')
            ->paginate(9)
            ->withQueryString();

        return view('site.news.index', [
            'seo' => $seo->build($activeCategory !== null ? 'Berita: '.$activeCategory->name : 'Berita', $activeCategory?->description),
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'articles' => $articles,
        ]);
    }

    public function article(string $slug, PublicSeo $seo): View
    {
        $article = Article::query()->published()->where('slug', $slug)->whereHas('category')
            ->with(['featuredMedia', 'category', 'author:id,name', 'tags', 'seo.ogImage'])
            ->firstOrFail();

        $related = Article::query()->published()->whereKeyNot($article->id)
            ->where('article_category_id', $article->article_category_id)
            ->latest('published_at')->limit(3)->get();

        return view('site.news.show', [
            'seo' => $seo->build($article->title, $article->excerpt ?: $article->body, $article, $article->featuredMedia, 'article'),
            'article' => $article,
            'related' => $related,
        ]);
    }

    public function galleries(PublicSeo $seo): View
    {
        $galleries = Gallery::query()->published()->with('coverMedia')->withCount('items')
            ->orderBy('sort_order')->latest('published_at')
            ->paginate(12);

        return view('site.gallery.index', ['seo' => $seo->build('Galeri'), 'galleries' => $galleries]);
    }

    public function gallery(string $slug, PublicSeo $seo): View
    {
        $gallery = Gallery::query()->published()->where('slug', $slug)->with(['coverMedia', 'items.media', 'seo.ogImage'])->firstOrFail();

        return view('site.gallery.show', [
            'seo' => $seo->build($gallery->title, $gallery->description, $gallery, $gallery->coverMedia ?? $gallery->items->first()?->media),
            'gallery' => $gallery,
        ]);
    }

    public function page(string $slug, PublicSeo $seo): View
    {
        $page = Page::query()->published()->where('slug', $slug)->with(['featuredMedia', 'seo.ogImage'])->firstOrFail();

        return view('site.page', [
            'seo' => $seo->build($page->title, $page->excerpt ?: $page->body, $page, $page->featuredMedia),
            'page' => $page,
        ]);
    }

    public function rfq(PublicSeo $seo): View
    {
        return view('site.rfq.create', ['seo' => $seo->build('Permintaan Penawaran (RFQ)')]);
    }

    /**
     * Shown once after a successful submission; the reference number only travels in the session flash.
     */
    public function rfqThanks(Request $request, PublicSeo $seo): View|RedirectResponse
    {
        $rfqNumber = $request->session()->get('rfq_number');
        if (! is_string($rfqNumber)) {
            return redirect()->route('rfq.create');
        }

        return view('site.rfq.thanks', ['seo' => $seo->build('Permintaan terkirim'), 'rfqNumber' => $rfqNumber]);
    }

    public function contact(PublicSeo $seo, SiteSettings $settings): View
    {
        return view('site.contact', [
            'seo' => $seo->build('Kontak'),
            'company' => $settings->publicValues(),
        ]);
    }
}
