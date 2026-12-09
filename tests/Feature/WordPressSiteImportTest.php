<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Gallery;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Services\SiteSettings;
use App\Services\WordPressSiteImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WordPressSiteImportTest extends TestCase
{
    use RefreshDatabase;

    private string $workDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->workDirectory = storage_path('framework/testing/wp-site-'.bin2hex(random_bytes(4)));
        config(['wordpress_import' => $this->importConfig()]);
        $this->writeSnapshot();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->workDirectory);

        parent::tearDown();
    }

    #[Test]
    public function dry_run_reports_every_source_item_without_writing(): void
    {
        $result = app(WordPressSiteImporter::class)->import(false, false);

        $this->assertSame(0, Page::query()->count());
        $this->assertSame(0, Media::query()->count());
        $this->assertSame(0, Redirect::query()->count());
        $this->assertFileExists($result['log']);
        $this->assertFileDoesNotExist($this->workDirectory.'/mapping.json');

        $statuses = collect($result['entries'])->pluck('status')->unique()->all();
        $this->assertNotContains(WordPressSiteImporter::IMPORTED, $statuses);
        $this->assertTrue(collect($result['entries'])->contains(fn (array $entry): bool => $entry['type'] === 'halaman' && $entry['status'] === WordPressSiteImporter::DISCOVERED));
        $this->assertTrue(collect($result['entries'])->contains(fn (array $entry): bool => $entry['type'] === 'halaman' && $entry['status'] === WordPressSiteImporter::SKIPPED && str_contains($entry['source'], 'sample-page')));
        $this->assertTrue(collect($result['entries'])->contains(fn (array $entry): bool => $entry['type'] === 'produk' && $entry['status'] === WordPressSiteImporter::NEEDS_OWNER_REVIEW));
    }

    #[Test]
    public function commit_imports_content_through_the_cms_and_a_rerun_creates_no_duplicates(): void
    {
        $importer = app(WordPressSiteImporter::class);
        $importer->import(true, true);

        $page = Page::query()->where('slug', 'tentang-kami')->sole();
        $this->assertSame('published', $page->status->value);
        $this->assertStringNotContainsString('[one_third]', $page->body);
        $this->assertStringNotContainsString('<img', $page->body);
        $this->assertStringNotContainsString('<script', $page->body);
        $this->assertStringContainsString('Bertanggung jawab', $page->body, 'Light typo fix applied.');
        $this->assertNotNull($page->featured_media_id);

        $product = Product::query()->where('slug', 'buku')->sole();
        $this->assertSame('Berbagai Jenis Buku', $product->excerpt);
        $this->assertTrue($product->categories()->where('slug', 'ragam-produk')->exists());
        $this->assertSame(2, $product->images()->count(), 'Linked full-size images, each imported once.');
        $this->assertSame(0, $product->specifications()->count(), 'No specification is invented.');

        $item = ManufacturingItem::query()->where('slug', 'mesin-ctp')->sole();
        $this->assertSame('<p>Mesin CTP untuk proses pembuatan plat.</p>', $item->description);
        $this->assertSame(1, $item->media()->count());
        $this->assertSame('proses-pra-cetak', $item->section->slug);

        $article = Article::query()->where('slug', 'kegiatan-baru')->sole();
        $this->assertSame('Berita', $article->category->name);
        $this->assertSame('2020-09-02 04:50:37', $article->published_at->utc()->format('Y-m-d H:i:s'));
        $gallery = Gallery::query()->where('slug', 'kegiatan-baru')->sole();
        $this->assertSame('Foto jalan sehat', $gallery->items()->value('caption'));

        $settings = app(SiteSettings::class)->all();
        $this->assertSame('Percetakan Contoh Klaten', $settings['site_name']);
        $this->assertSame('(0272) 000000', $settings['company_phone']);
        $this->assertSame("Jl. Contoh No. 1\nKlaten 57400", $settings['company_address']);

        $this->assertDatabaseHas('redirects', ['old_url' => '/post-2/', 'new_url' => '/berita/kegiatan-baru', 'is_active' => true]);
        $this->assertDatabaseHas('redirects', ['old_url' => '/hubungi-kami/', 'new_url' => '/kontak']);
        $this->assertDatabaseMissing('redirects', ['old_url' => '/sample-page/']);

        $this->assertSame(['Beranda', 'Perusahaan'], MenuItem::query()->whereNull('parent_id')->orderBy('sort_order')->pluck('label')->all());
        $this->assertSame('Tentang Kami', MenuItem::query()->whereNotNull('parent_id')->value('label'));

        $counts = $this->contentCounts();
        $rerun = $importer->import(true, true);

        $this->assertSame($counts, $this->contentCounts());
        $this->assertNotContains(WordPressSiteImporter::IMPORTED, collect($rerun['entries'])->where('type', '!=', 'media')->pluck('status')->all());
        $this->assertFileExists($this->workDirectory.'/mapping.json');
    }

    #[Test]
    public function an_existing_slug_is_never_overwritten(): void
    {
        $existing = Page::factory()->create(['slug' => 'tentang-kami', 'title' => 'Halaman milik owner']);

        $result = app(WordPressSiteImporter::class)->import(true, true);

        $this->assertSame('Halaman milik owner', $existing->fresh()->title);
        $this->assertSame(1, Page::query()->where('slug', 'tentang-kami')->count());
        $this->assertTrue(collect($result['entries'])->contains(fn (array $entry): bool => $entry['status'] === WordPressSiteImporter::FAILED && $entry['type'] === 'halaman'));
    }

    #[Test]
    public function default_mode_imports_drafts_with_inactive_redirects_and_keeps_existing_settings(): void
    {
        app(SiteSettings::class)->save(['site_name' => 'Nama dari owner'], null);

        app(WordPressSiteImporter::class)->import(true, false);

        $this->assertSame('draft', Page::query()->where('slug', 'tentang-kami')->sole()->status->value);
        $this->assertSame('draft', ManufacturingSection::query()->sole()->status->value);
        $this->assertSame('draft', ProductCategory::query()->sole()->status->value);
        $this->assertFalse(Redirect::query()->where('is_active', true)->exists());
        $this->assertSame('Nama dari owner', app(SiteSettings::class)->get('site_name'));
    }

    #[Test]
    public function menu_import_deactivates_existing_items_instead_of_deleting_them(): void
    {
        $menu = Menu::factory()->create(['location' => 'header']);
        $oldItem = MenuItem::factory()->create(['menu_id' => $menu->id, 'label' => 'Lama']);

        app(WordPressSiteImporter::class)->import(true, true);

        $this->assertFalse($oldItem->fresh()->is_active);
        $this->assertSame(1, Menu::query()->where('location', 'header')->count());
    }

    #[Test]
    public function fetch_only_sends_get_requests_and_writes_the_snapshot(): void
    {
        File::deleteDirectory($this->workDirectory);
        $png = $this->png(9);
        Http::fake([
            'example.test/wp-json/wp/v2/media*' => Http::response([['id' => 100, 'source_url' => 'https://example.test/wp-content/uploads/2020/05/foto.png']], 200, ['X-WP-TotalPages' => '1']),
            'example.test/wp-json/wp/v2/pages*' => Http::response([['id' => 10, 'content' => ['rendered' => '<img src="https://example.test/wp-content/uploads/2020/05/lain.png">']]], 200, ['X-WP-TotalPages' => '1']),
            'example.test/wp-json/wp/v2/*' => Http::response([], 200, ['X-WP-TotalPages' => '1']),
            'example.test/wp-json/' => Http::response(['name' => 'Situs', 'description' => 'Tagline']),
            'example.test/wp-content/uploads/2020/05/foto.png' => Http::response($png),
            'example.test/wp-content/uploads/2020/05/lain.png' => Http::response('', 404),
            'example.test/' => Http::response('<html><footer>Kantor</footer></html>'),
        ]);

        $result = app(WordPressSiteImporter::class)->fetch();

        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET');
        Http::assertNotSent(fn (Request $request): bool => $request->method() !== 'GET');
        $this->assertSame(['ok' => 1, 'already' => 0, 'failed' => 1], $result['downloads']);
        $this->assertFileExists($this->workDirectory.'/snapshot/uploads/2020/05/foto.png');
        $this->assertFileExists($this->workDirectory.'/snapshot/pages.json');
        $this->assertSame('Situs', json_decode((string) file_get_contents($this->workDirectory.'/snapshot/site.json'), true)['name']);
    }

    #[Test]
    public function the_command_runs_a_dry_run_by_default(): void
    {
        $this->artisan('app:import-wordpress-site')
            ->expectsOutputToContain('DRY RUN')
            ->assertSuccessful();

        $this->assertSame(0, Page::query()->count());
    }

    /**
     * @return array<string, int>
     */
    private function contentCounts(): array
    {
        return [
            'pages' => Page::query()->count(),
            'products' => Product::query()->count(),
            'categories' => ProductCategory::query()->count(),
            'sections' => ManufacturingSection::query()->count(),
            'items' => ManufacturingItem::query()->count(),
            'articles' => Article::query()->count(),
            'galleries' => Gallery::query()->count(),
            'media' => Media::query()->count(),
            'redirects' => Redirect::query()->count(),
            'menu_items' => MenuItem::query()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function importConfig(): array
    {
        return [
            'source_url' => 'https://example.test',
            'snapshot_path' => $this->workDirectory.'/snapshot',
            'work_path' => $this->workDirectory,
            'user_agent' => 'test-agent',
            'typo_fixes' => ['Betanggung jawab' => 'Bertanggung jawab'],
            'settings' => [
                'site_name' => ['from' => 'site_name'],
                'company_address' => ['from' => 'footer_address'],
                'company_phone' => ['from' => 'footer_phone'],
            ],
            'pages' => [10 => ['slug' => 'tentang-kami', 'menu_label' => 'Tentang Kami']],
            'product_category' => [
                'wp_ids' => [30],
                'name' => 'Ragam Produk',
                'slug' => 'ragam-produk',
                'description' => ['page' => 30, 'match' => 'Segala macam'],
            ],
            'products' => [20 => ['slug' => 'buku', 'description_match' => 'Berbagai Jenis Buku']],
            'manufacturing' => [
                40 => ['slug' => 'proses-pra-cetak', 'items' => [
                    ['title' => 'Mesin CTP', 'match' => ['Mesin CTP'], 'images' => ['mesin.png']],
                ]],
            ],
            'article_category' => ['wp_slug' => 'news', 'slug' => 'news', 'name' => 'Berita'],
            'posts' => [50 => ['slug' => 'kegiatan-baru']],
            'skipped_pages' => [
                2 => ['reason' => 'Halaman contoh bawaan WordPress.', 'redirect_to' => null],
                60 => ['reason' => 'Formulir kontak.', 'redirect_to' => '/kontak'],
            ],
            'menus' => [
                'header' => [
                    ['label' => 'Beranda', 'target' => 'route:home'],
                    ['label' => 'Perusahaan', 'target' => 'page:10', 'children' => [['label' => null, 'target' => 'page:10']]],
                ],
            ],
        ];
    }

    private function writeSnapshot(): void
    {
        $path = $this->workDirectory.'/snapshot';
        $upload = fn (string $file): string => "https://example.test/wp-content/uploads/2020/05/{$file}";

        $page = fn (int $id, string $slug, string $title, string $content, int $featured = 0): array => [
            'id' => $id, 'slug' => $slug, 'link' => "https://example.test/{$slug}/", 'date_gmt' => '2020-05-26T03:41:51',
            'title' => ['rendered' => $title], 'content' => ['rendered' => $content], 'featured_media' => $featured,
        ];

        $files = [
            'pages.json' => [
                $page(10, 'tentang-pt-contoh', 'Tentang Kami', '[one_third_first]<figure><img src="'.$upload('gedung-300x200.png').'"></figure><p>Betanggung jawab kepada pelanggan.</p><script>alert(1)</script>[/one_third_first]'),
                $page(20, 'buku', 'Buku', '<p>Berbagai Jenis Buku</p><a href="'.$upload('buku.png').'"><img src="'.$upload('buku-300x225.png').'"></a><a href="'.$upload('buku2.png').'"><img src="'.$upload('buku2-300x225.png').'"></a>'),
                $page(30, 'ragam-produk', 'Ragam Produk', '<p>Segala macam jenis buku dan majalah.</p>'),
                $page(40, 'proses-pra-cetak', 'Proses Pra Cetak', '<ul><li>Mesin CTP untuk proses pembuatan plat.</li></ul>'),
                $page(2, 'sample-page', 'Sample Page', '<p>Demo</p>'),
                $page(60, 'hubungi-kami', 'Hubungi Kami', ''),
            ],
            'posts' => [],
            'media.json' => [
                ['id' => 101, 'source_url' => $upload('gedung.png'), 'alt_text' => 'Gedung', 'title' => ['rendered' => 'gedung'], 'caption' => ['rendered' => ''], 'media_details' => ['sizes' => ['medium' => ['source_url' => $upload('gedung-300x200.png')]]]],
                ['id' => 102, 'source_url' => $upload('buku.png'), 'alt_text' => '', 'title' => ['rendered' => 'buku'], 'caption' => ['rendered' => ''], 'media_details' => ['sizes' => []]],
                ['id' => 103, 'source_url' => $upload('mesin.png'), 'alt_text' => '', 'title' => ['rendered' => 'mesin'], 'caption' => ['rendered' => ''], 'media_details' => ['sizes' => []]],
            ],
            'categories.json' => [['id' => 2, 'slug' => 'news', 'name' => 'Berita', 'count' => 1], ['id' => 1, 'slug' => 'uncategorized', 'name' => 'Uncategorized', 'count' => 0]],
            'tags.json' => [],
            'site.json' => ['name' => 'PERCETAKAN CONTOH KLATEN', 'description' => 'Tagline'],
        ];
        $files['posts.json'] = [[
            'id' => 50, 'slug' => 'post-2', 'link' => 'https://example.test/post-2/', 'date_gmt' => '2020-09-02T04:50:37',
            'title' => ['rendered' => 'Kegiatan Baru'], 'excerpt' => ['rendered' => '<p>Ringkasan kegiatan Read More</p>'], 'featured_media' => 0,
            'content' => ['rendered' => '<figure><img src="'.$upload('jalan.png').'"><figcaption>Foto jalan sehat</figcaption></figure><p>Isi berita.</p>'],
        ]];
        unset($files['posts']);

        File::ensureDirectoryExists($path.'/uploads/2020/05');
        foreach ($files as $name => $data) {
            File::put("{$path}/{$name}", json_encode($data));
        }
        File::put($path.'/home.html', '<html><body><footer><div>Kantor</div><p>Jl. Contoh No. 1<br>Klaten 57400</p><div>Kontak</div><p>Telepon : (0272) 000000</p></footer></body></html>');

        foreach (['gedung.png', 'buku.png', 'buku2.png', 'mesin.png', 'jalan.png'] as $seed => $file) {
            File::put("{$path}/uploads/2020/05/{$file}", $this->png($seed));
        }
    }

    /**
     * A small valid PNG with distinct pixels per seed (no GD needed), so checksums differ.
     */
    private function png(int $seed): string
    {
        $raw = "\0".chr(($seed * 40) % 256).chr(($seed * 90) % 256).chr(200)."\0".chr(10).chr(20).chr($seed);
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', 1, 2, 8, 2, 0, 0, 0))
            .$chunk('IDAT', (string) gzcompress($raw))
            .$chunk('IEND', '');
    }
}
