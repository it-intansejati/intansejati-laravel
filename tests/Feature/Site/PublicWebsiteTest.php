<?php

namespace Tests\Feature\Site;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Gallery;
use App\Models\GalleryItem;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use App\Models\User;
use App\Services\SiteSettings;
use App\Support\UrlNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_site_renders_on_an_empty_database_and_is_not_indexable_before_launch(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('PT Intan Sejati')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        foreach (['products.index', 'manufacturing.index', 'news.index', 'gallery.index', 'contact'] as $route) {
            $this->get(route($route))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $this->get('/up')->assertOk();
        $this->get('/kontak')->assertSee('Informasi kontak akan segera tersedia.');
    }

    #[Test]
    public function only_published_pages_are_reachable(): void
    {
        Page::factory()->create(['slug' => 'tentang-kami', 'title' => 'Tentang Kami', 'status' => 'published', 'published_at' => now()->subDay(), 'body' => '<p>Isi halaman</p>']);
        Page::factory()->create(['slug' => 'draf', 'status' => 'draft']);
        Page::factory()->create(['slug' => 'nanti', 'status' => 'published', 'published_at' => now()->addDay()]);
        Page::factory()->create(['slug' => 'dihapus', 'status' => 'published', 'published_at' => now()->subDay()])->delete();

        $this->get('/tentang-kami')->assertOk()->assertSee('Tentang Kami')->assertSee('Isi halaman');
        $this->get('/draf')->assertNotFound();
        $this->get('/nanti')->assertNotFound();
        $this->get('/dihapus')->assertNotFound();
        $this->get('/Tentang-Kami')->assertNotFound();
    }

    #[Test]
    public function stored_html_is_sanitised_again_on_output(): void
    {
        $page = Page::factory()->create(['slug' => 'uji', 'status' => 'published', 'published_at' => now()->subDay()]);
        DB::table('pages')->where('id', $page->id)->update(['body' => '<p onclick="x()">Aman<script>alert(1)</script><a href="javascript:alert(2)">tautan</a></p>']);

        $this->get('/uji')->assertOk()
            ->assertSee('<p>Aman<a>tautan</a></p>', false)
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('javascript:', false);
    }

    #[Test]
    public function products_follow_category_publication_and_show_their_details(): void
    {
        $parent = ProductCategory::factory()->create(['slug' => 'buku', 'name' => 'Buku', 'status' => 'published', 'sort_order' => 1]);
        $child = ProductCategory::factory()->create(['slug' => 'hardcover', 'name' => 'Hardcover', 'status' => 'published', 'parent_id' => $parent->id, 'sort_order' => 2]);
        $draftCategory = ProductCategory::factory()->create(['slug' => 'draf', 'status' => 'draft']);
        $orphanChild = ProductCategory::factory()->create(['slug' => 'yatim', 'status' => 'published', 'parent_id' => $draftCategory->id]);

        $product = Product::factory()->published()->create(['slug' => 'buku-tahunan', 'name' => 'Buku Tahunan', 'sku' => 'BT-1']);
        $product->categories()->attach([$parent->id, $child->id]);
        $media = Media::factory()->create(['alt_text' => 'Sampul buku']);
        ProductImage::factory()->create(['product_id' => $product->id, 'media_id' => $media->id, 'alt_text' => 'Tampak depan']);
        ProductSpecification::factory()->create(['product_id' => $product->id, 'label' => 'Ukuran', 'value' => 'A4', 'unit' => null]);

        $hidden = Product::factory()->published()->create(['slug' => 'tersembunyi', 'name' => 'Produk Tersembunyi']);
        $hidden->categories()->attach($draftCategory);
        $draftProduct = Product::factory()->create(['slug' => 'masih-draf', 'name' => 'Produk Draf']);
        $draftProduct->categories()->attach($parent);

        $this->get('/produk')->assertOk()->assertSee('Buku Tahunan')->assertSee('Hardcover')
            ->assertDontSee('Produk Tersembunyi')->assertDontSee('Produk Draf');
        $this->get('/produk/buku')->assertOk()->assertSee('Buku Tahunan');
        $this->get('/produk/hardcover')->assertOk()->assertSee('Buku Tahunan');
        $this->get('/produk/draf')->assertNotFound();
        $this->get('/produk/yatim')->assertNotFound();

        $this->get('/produk/hardcover/buku-tahunan')->assertOk()
            ->assertSee('Ukuran')->assertSee('A4')->assertSee('SKU: BT-1')->assertSee('alt="Tampak depan"', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', ['buku', 'buku-tahunan']).'">', false);
        $this->get('/produk/draf/tersembunyi')->assertNotFound();
        $this->get('/produk/buku/masih-draf')->assertNotFound();
        $this->get('/produk/buku/tersembunyi')->assertNotFound();
    }

    #[Test]
    public function manufacturing_news_and_galleries_show_only_published_content(): void
    {
        $section = ManufacturingSection::factory()->create(['slug' => 'pencetakan', 'title' => 'Pencetakan', 'status' => 'published']);
        ManufacturingItem::factory()->create(['section_id' => $section->id, 'title' => 'Mesin Terbit', 'status' => 'published']);
        ManufacturingItem::factory()->create(['section_id' => $section->id, 'title' => 'Mesin Draf', 'status' => 'draft']);
        ManufacturingSection::factory()->create(['slug' => 'rahasia', 'status' => 'draft']);

        $this->get('/manufaktur')->assertOk()->assertSee('Pencetakan');
        $this->get('/manufaktur/pencetakan')->assertOk()->assertSee('Mesin Terbit')->assertDontSee('Mesin Draf');
        $this->get('/manufaktur/rahasia')->assertNotFound();

        $category = ArticleCategory::factory()->create(['slug' => 'perusahaan', 'name' => 'Perusahaan']);
        $other = ArticleCategory::factory()->create(['slug' => 'industri', 'name' => 'Industri']);
        Article::factory()->create(['article_category_id' => $category->id, 'slug' => 'kabar-a', 'title' => 'Kabar A', 'status' => 'published', 'published_at' => now()->subDay()]);
        Article::factory()->create(['article_category_id' => $other->id, 'slug' => 'kabar-b', 'title' => 'Kabar B', 'status' => 'published', 'published_at' => now()->subDay()]);
        Article::factory()->create(['article_category_id' => $category->id, 'slug' => 'kabar-nanti', 'title' => 'Kabar Nanti', 'status' => 'published', 'published_at' => now()->addDay()]);
        $orphan = Article::factory()->create(['slug' => 'kabar-yatim', 'title' => 'Kabar Yatim', 'status' => 'published', 'published_at' => now()->subDay()]);
        $orphan->category->delete();

        $this->get('/berita')->assertOk()->assertSee('Kabar A')->assertSee('Kabar B')->assertDontSee('Kabar Nanti')->assertDontSee('Kabar Yatim');
        $this->get('/berita?kategori=industri')->assertOk()->assertSee('Kabar B')->assertDontSee('Kabar A');
        $this->get('/berita/kabar-a')->assertOk()->assertSee('Kabar A');
        $this->get('/berita/kabar-nanti')->assertNotFound();
        $this->get('/berita/kabar-yatim')->assertNotFound();

        $gallery = Gallery::factory()->published()->create(['slug' => 'pameran', 'title' => 'Pameran']);
        GalleryItem::factory()->create(['gallery_id' => $gallery->id, 'caption' => 'Stan pameran']);
        Gallery::factory()->create(['slug' => 'draf-galeri', 'title' => 'Galeri Draf']);

        $this->get('/galeri')->assertOk()->assertSee('Pameran')->assertSee('1 foto')->assertDontSee('Galeri Draf');
        $this->get('/galeri/pameran')->assertOk()->assertSee('Stan pameran');
        $this->get('/galeri/draf-galeri')->assertNotFound();
    }

    #[Test]
    public function header_menu_shows_only_resolvable_active_items(): void
    {
        $menu = Menu::factory()->create(['location' => 'header', 'status' => Menu::STATUS_ACTIVE]);
        $published = Page::factory()->create(['slug' => 'profil', 'status' => 'published', 'published_at' => now()->subDay()]);
        $draft = Page::factory()->create(['slug' => 'belum', 'status' => 'draft']);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Profil Kami', 'page_id' => $published->id, 'route_name' => null, 'url' => null, 'sort_order' => 1]);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Halaman Draf', 'page_id' => $draft->id, 'route_name' => null, 'url' => null]);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Produk Kami', 'page_id' => null, 'route_name' => 'products.index', 'url' => null]);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Minta RFQ', 'page_id' => null, 'route_name' => 'rfq.create', 'url' => null]);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Route Di Luar Allowlist', 'page_id' => null, 'route_name' => 'admin.users.index', 'url' => null]);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Disembunyikan', 'page_id' => null, 'route_name' => null, 'url' => '/x', 'is_active' => false]);
        MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Katalog PDF', 'page_id' => null, 'route_name' => null, 'url' => 'https://example.com/katalog.pdf', 'target' => '_blank']);

        $this->get('/profil')->assertOk()
            ->assertSee('Profil Kami')->assertSee('Produk Kami')->assertSee('Katalog PDF')->assertSee('Minta RFQ')
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertDontSee('Halaman Draf')->assertDontSee('Disembunyikan')->assertDontSee('Route Di Luar Allowlist');

        $menu->update(['status' => Menu::STATUS_INACTIVE]);
        $this->get('/profil')->assertDontSee('Produk Kami');
    }

    #[Test]
    public function seo_metadata_and_settings_drive_the_head_once_indexing_is_allowed(): void
    {
        $page = Page::factory()->create(['slug' => 'profil', 'title' => 'Profil', 'status' => 'published', 'published_at' => now()->subDay()]);
        SeoMetadata::factory()->create([
            'seoable_type' => 'page', 'seoable_id' => $page->id,
            'meta_title' => 'Profil Perusahaan', 'meta_description' => 'Deskripsi SEO', 'og_title' => 'OG Profil', 'robots' => 'noindex,follow',
        ]);
        app(SiteSettings::class)->save(['site_name' => 'Situs Uji', 'seo_allow_indexing' => true, 'company_phone' => '021-000'], User::factory()->create()->id);

        $this->get('/profil')->assertOk()
            ->assertSee('<title>Profil Perusahaan · Situs Uji</title>', false)
            ->assertSee('<meta name="description" content="Deskripsi SEO">', false)
            ->assertSee('<meta property="og:title" content="OG Profil">', false)
            ->assertSee('<meta name="robots" content="noindex, follow">', false)
            ->assertSee('021-000')
            ->assertHeaderMissing('X-Robots-Tag');

        $this->get('/')->assertSee('<meta name="robots" content="index, follow">', false);
    }

    #[Test]
    public function unmatched_urls_use_active_redirects_and_count_hits(): void
    {
        $permanent = Redirect::factory()->create(['old_url' => '/buku-majalah/', 'new_url' => '/produk/buku', 'status_code' => 301]);
        Redirect::factory()->create(['old_url' => '/lama.php?id=5', 'new_url' => 'https://example.com/baru', 'status_code' => 302]);
        Redirect::factory()->gone()->create(['old_url' => '/promo-lama']);
        Redirect::factory()->create(['old_url' => '/nonaktif', 'new_url' => '/x', 'is_active' => false]);

        $this->get('/buku-majalah/')->assertStatus(301)->assertRedirect('/produk/buku');
        $this->get('/buku-majalah')->assertStatus(301)->assertRedirect('/produk/buku');
        $this->assertSame(2, $permanent->fresh()->hit_count);

        $this->get('/lama.php?id=5')->assertStatus(302)->assertRedirect('https://example.com/baru');
        $this->get('/lama.php?id=6')->assertNotFound();
        $this->get('/promo-lama')->assertStatus(410)->assertSee('Halaman sudah tidak tersedia');
        $this->get('/nonaktif')->assertNotFound();
        $this->get('/tidak-ada/sama-sekali')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->post('/buku-majalah/')->assertStatus(405);

        Redirect::factory()->create(['old_url' => '/produk/kategori-lama/produk-lama', 'new_url' => '/produk']);
        $this->get('/produk/kategori-lama/produk-lama')->assertStatus(301)->assertRedirect('/produk');
        Redirect::query()->insert(['old_url' => '/admin/tidak-ada', 'old_url_hash' => UrlNormalizer::hash('/admin/tidak-ada'), 'new_url' => 'https://example.com', 'method' => 'GET', 'status_code' => 301, 'is_active' => true, 'hit_count' => 0]);
        $this->get('/admin/tidak-ada')->assertNotFound();
    }

    #[Test]
    public function the_sitemap_lists_published_indexable_urls_only(): void
    {
        Page::factory()->create(['slug' => 'profil', 'status' => 'published', 'published_at' => now()->subDay()]);
        $hidden = Page::factory()->create(['slug' => 'privat', 'status' => 'published', 'published_at' => now()->subDay()]);
        SeoMetadata::factory()->create(['seoable_type' => 'page', 'seoable_id' => $hidden->id, 'robots' => 'noindex,nofollow']);
        Page::factory()->create(['slug' => 'draf', 'status' => 'draft']);
        $category = ProductCategory::factory()->create(['slug' => 'kalender', 'status' => 'published']);
        Product::factory()->published()->create(['slug' => 'kalender-meja'])->categories()->attach($category);

        $this->get('/sitemap.xml')->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('page.show', 'profil'), false)
            ->assertSee(route('products.show', ['kalender', 'kalender-meja']), false)
            ->assertDontSee(route('page.show', 'privat'), false)
            ->assertDontSee(route('page.show', 'draf'), false);
    }
}
