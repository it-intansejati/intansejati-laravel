<?php

namespace App\Services;

use App\Exceptions\MediaRuleViolation;
use App\Models\Article;
use App\Models\ArticleCategory;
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
use App\Support\HtmlSanitizer;
use App\Support\RedirectRules;
use App\Support\UrlNormalizer;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Migrates the public content of the WordPress site into the CMS (task "WordPress content audit & migration").
 *
 * Two steps:
 * - fetch(): read-only GET requests to the public WordPress REST API and uploads; saves a local snapshot.
 *   WordPress itself is never changed.
 * - import(): reads only the snapshot and config/wordpress_import.php (structure map). Dry run unless $commit.
 *
 * Safety rules: re-runnable without duplicates (source-to-CMS ID map in mapping.json; existing slugs are never
 * overwritten), images go through the Media Library checks, HTML passes the CMS sanitizer, comments are never
 * imported, and nothing is deleted. Each run writes a JSON log with one status per source item.
 */
class WordPressSiteImporter
{
    public const DISCOVERED = 'DISCOVERED';

    public const IMPORTED = 'IMPORTED';

    public const SKIPPED = 'SKIPPED';

    public const FAILED = 'FAILED';

    public const NEEDS_OWNER_REVIEW = 'NEEDS OWNER REVIEW';

    private const COLLECTIONS = ['pages', 'posts', 'media', 'categories', 'tags'];

    /** @var array<string, mixed> */
    private array $config = [];

    private bool $commit = false;

    private bool $publish = false;

    /** @var list<array{status: string, type: string, source: string, target: string, note: string}> */
    private array $entries = [];

    /** @var array<string, array{model: class-string<Model>, id: int}> source key => CMS record */
    private array $mapping = [];

    /** @var array<string, array<int, array<string, mixed>>> collection => id => item */
    private array $snapshot = [];

    /** @var array<string, int> exact upload URL (any size) => attachment id */
    private array $urlIndex = [];

    /** @var array<string, int> normalised file name => attachment id */
    private array $nameIndex = [];

    /** @var array<string, string> normalised file name => absolute local path of a downloaded upload */
    private array $fileIndex = [];

    /** @var array<string, true> media keys counted during a dry run */
    private array $plannedMedia = [];

    private ?string $caBundle = null;

    /** @var array<string, true> typos corrected in imported text */
    private array $typoCorrections = [];

    public function __construct(
        private readonly MediaLibrary $mediaLibrary,
        private readonly SiteSettings $settings,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Downloads the public REST collections, the home page and every referenced upload into the snapshot folder.
     * TLS verification always stays on; $caBundle points to a CA file when PHP has none configured.
     *
     * @return array{collections: array<string, int>, downloads: array<string, int>, failed: list<string>, path: string}
     */
    public function fetch(?string $caBundle = null): array
    {
        $this->config = config('wordpress_import');
        if ($caBundle !== null && ! is_file($caBundle)) {
            throw new RuntimeException("File CA bundle tidak ditemukan: {$caBundle}");
        }
        $this->caBundle = $caBundle;
        $base = rtrim($this->config['source_url'], '/');
        $path = $this->config['snapshot_path'];
        File::ensureDirectoryExists($path.'/uploads');

        $site = $this->get($base.'/wp-json/')->json();
        File::put($path.'/site.json', json_encode(['name' => $site['name'] ?? null, 'description' => $site['description'] ?? null, 'url' => $site['url'] ?? $base], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $counts = [];
        $collections = [];
        foreach (self::COLLECTIONS as $collection) {
            $items = [];
            $page = 1;
            do {
                $response = $this->get($base."/wp-json/wp/v2/{$collection}", ['per_page' => 100, 'page' => $page]);
                $items = array_merge($items, $response->json());
                $totalPages = (int) ($response->header('X-WP-TotalPages') ?: 1);
                $page++;
            } while ($page <= $totalPages);

            File::put("{$path}/{$collection}.json", json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $counts[$collection] = count($items);
            $collections[$collection] = $items;
        }

        File::put($path.'/home.html', $this->get($base.'/')->body());

        $urls = [];
        foreach ($collections['media'] as $media) {
            $urls[] = (string) $media['source_url'];
        }
        foreach ([...$collections['pages'], ...$collections['posts']] as $item) {
            $urls = [...$urls, ...$this->uploadUrls((string) ($item['content']['rendered'] ?? ''))];
        }

        $downloads = ['ok' => 0, 'already' => 0, 'failed' => 0];
        $failed = [];
        $statuses = [];
        foreach (array_unique($urls) as $url) {
            $relative = $this->uploadRelativePath($url);
            if ($relative === null) {
                continue;
            }
            $target = $path.'/uploads/'.$relative;
            if (is_file($target)) {
                $downloads['already']++;
                $statuses[$url] = 200;

                continue;
            }

            try {
                $response = $this->http()->timeout(60)->get($url);
                $statuses[$url] = $response->status();
                if ($response->successful()) {
                    File::ensureDirectoryExists(dirname($target));
                    File::put($target, $response->body());
                    $downloads['ok']++;

                    continue;
                }
            } catch (Throwable) {
                $statuses[$url] = 0;
            }
            $downloads['failed']++;
            $failed[] = $url;
        }

        File::put($path.'/fetch-report.json', json_encode(['fetched_at' => now()->toIso8601String(), 'source' => $base, 'collections' => $counts, 'uploads' => $statuses], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return ['collections' => $counts, 'downloads' => $downloads, 'failed' => $failed, 'path' => $path];
    }

    /**
     * @return array{entries: list<array{status: string, type: string, source: string, target: string, note: string}>, summary: array<string, int>, log: string}
     */
    public function import(bool $commit, bool $publish): array
    {
        $this->config = config('wordpress_import');
        $this->commit = $commit;
        $this->publish = $publish;
        $this->entries = [];
        $this->plannedMedia = [];
        $this->typoCorrections = [];

        $this->loadSnapshot();
        $this->loadMapping();
        $this->buildMediaIndexes();

        $this->inventory();
        $this->importSettings();
        $this->importPages();
        $this->importProducts();
        $this->importManufacturing();
        $this->importPosts();
        $this->importMenus();
        $this->importRedirects();
        $this->importRemainingMedia();

        $wroteContent = collect($this->entries)->contains(fn (array $entry): bool => $entry['status'] === self::IMPORTED && $entry['type'] !== 'media');
        if (! $this->commit || $wroteContent) {
            foreach (array_keys($this->typoCorrections) as $typo) {
                $this->entry($this->commit ? self::IMPORTED : self::DISCOVERED, 'koreksi ejaan', $typo, $this->config['typo_fixes'][$typo], 'Koreksi ringan tanpa mengubah makna.');
            }
        }

        if ($this->commit) {
            $this->saveMapping();
            $this->activityLogger->log('wordpress.site_imported', null, ['summary' => $this->summary(), 'published' => $this->publish]);
        }

        $log = $this->writeLog();

        return ['entries' => $this->entries, 'summary' => $this->summary(), 'log' => $log];
    }

    // ---------------------------------------------------------------- inventory

    private function inventory(): void
    {
        $known = array_merge(
            array_keys($this->config['pages']),
            array_keys($this->config['products']),
            array_keys($this->config['manufacturing']),
            $this->config['product_category']['wp_ids'],
        );

        foreach ($this->snapshot['pages'] as $id => $page) {
            if (in_array($id, $known, true)) {
                continue;
            }
            $skipped = $this->config['skipped_pages'][$id] ?? null;
            $skipped === null
                ? $this->entry(self::NEEDS_OWNER_REVIEW, 'halaman', $this->source($page), '-', 'Halaman WordPress belum dipetakan ke CMS.')
                : $this->entry(self::SKIPPED, 'halaman', $this->source($page), $skipped['redirect_to'] ?? '-', $skipped['reason']);
        }

        foreach ($this->snapshot['posts'] as $id => $post) {
            if (! isset($this->config['posts'][$id])) {
                $this->entry(self::NEEDS_OWNER_REVIEW, 'artikel', $this->source($post), '-', 'Artikel WordPress belum dipetakan.');
            }
        }

        foreach ($this->snapshot['categories'] as $category) {
            if ($category['slug'] !== $this->config['article_category']['wp_slug']) {
                $this->entry(self::SKIPPED, 'kategori artikel', "{$category['name']} ({$category['slug']})", '-', "Kategori bawaan/kosong ({$category['count']} artikel); artikel memakai kategori utama.");
            }
        }
        if ($this->snapshot['tags'] === []) {
            $this->entry(self::SKIPPED, 'tag artikel', '-', '-', 'WordPress tidak memiliki tag.');
        }
    }

    // ---------------------------------------------------------------- settings

    private function importSettings(): void
    {
        $site = $this->readJson('site.json');
        $footer = $this->footerValues();
        $sources = [
            'site_name' => $this->readableCase((string) ($site['name'] ?? '')),
            'site_description' => trim((string) ($site['description'] ?? '')),
            ...$footer,
        ];

        $current = $this->settings->all();
        $values = [];
        foreach ($this->config['settings'] as $key => $rule) {
            $value = isset($rule['from']) ? ($sources[$rule['from']] ?? '') : (string) $rule['value_from_text'];
            if (isset($rule['value_from_text']) && ! $this->appearsInSource($value)) {
                $this->entry(self::NEEDS_OWNER_REVIEW, 'pengaturan', $key, '-', 'Nilai tidak ditemukan di teks sumber; tidak diisi.');

                continue;
            }
            if ($value === '') {
                $this->entry(self::NEEDS_OWNER_REVIEW, 'pengaturan', $key, '-', 'Tidak ditemukan di website lama.');

                continue;
            }
            if (($current[$key] ?? null) !== null && $current[$key] !== '') {
                $this->entry(self::SKIPPED, 'pengaturan', $key, (string) $current[$key], 'Sudah diisi; tidak ditimpa.');

                continue;
            }

            $values[$key] = $value;
            $this->entry($this->commit ? self::IMPORTED : self::DISCOVERED, 'pengaturan', $key, $value, 'Dari judul/tagline/footer website lama.');
        }

        if ($this->commit && $values !== []) {
            $this->settings->save($values, null);
        }
    }

    /**
     * @return array{footer_address?: string, footer_phone?: string, footer_email?: string}
     */
    private function footerValues(): array
    {
        $html = (string) @file_get_contents($this->snapshotPath('home.html'));
        if (! preg_match('#<footer.*?</footer>#si', $html, $match)) {
            return [];
        }

        $text = (string) preg_replace('#<(script|style)[^>]*>.*?</\1>#si', '', $match[0]);
        $text = (string) preg_replace('#<(br|/p|/h\d|/li|/div)[^>]*>#i', "\n", $text);
        $lines = array_values(array_filter(array_map(
            fn (string $line): string => trim(html_entity_decode(strip_tags($line), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            preg_split('/\R/', $text) ?: [],
        ), fn (string $line): bool => $line !== ''));

        $values = [];
        $start = array_search('Kantor', $lines, true);
        $end = array_search('Kontak', $lines, true);
        if ($start !== false && $end !== false && $end > $start + 1) {
            $values['footer_address'] = implode("\n", array_slice($lines, $start + 1, $end - $start - 1));
        }
        foreach ($lines as $line) {
            if (preg_match('/^Telepon\s*:\s*(.+)$/i', $line, $phone)) {
                $values['footer_phone'] = trim($phone[1]);
            }
            if (preg_match('/^E-?mail\s*:\s*(\S+@\S+)$/i', $line, $email)) {
                $values['footer_email'] = trim($email[1]);
            }
        }

        return $values;
    }

    // ---------------------------------------------------------------- pages

    private function importPages(): void
    {
        foreach ($this->config['pages'] as $wpId => $map) {
            $source = $this->snapshot['pages'][$wpId] ?? null;
            if ($source === null) {
                $this->entry(self::FAILED, 'halaman', "WP #{$wpId}", $map['slug'], 'Tidak ada di snapshot.');

                continue;
            }

            $rendered = (string) $source['content']['rendered'];
            $this->record("page:{$wpId}", Page::class, $map['slug'], 'halaman', $source, '/'.$map['slug'], function () use ($source, $map, $rendered): Page {
                $featured = $this->attachment((int) $source['featured_media']) ?? $this->firstContentImage($rendered);

                return Page::create([
                    'title' => $map['title'] ?? $this->title($source),
                    'slug' => $map['slug'],
                    'excerpt' => null,
                    'body' => $this->cleanHtml($rendered),
                    'template' => 'default',
                    'status' => $this->status(),
                    'featured_media_id' => $featured?->id,
                    'published_at' => $this->date($source),
                ]);
            });
        }
    }

    // ---------------------------------------------------------------- products

    private function importProducts(): void
    {
        $map = $this->config['product_category'];
        $firstSource = $this->snapshot['pages'][$map['wp_ids'][0]] ?? null;
        $category = $this->record('product_category', ProductCategory::class, $map['slug'], 'kategori produk', $firstSource, '/produk/'.$map['slug'], function () use ($map): ProductCategory {
            $descriptionSource = $this->snapshot['pages'][$map['description']['page']] ?? null;
            $description = $descriptionSource === null ? null : $this->segmentText((string) $descriptionSource['content']['rendered'], $map['description']['match']);
            $imagePage = $this->snapshot['pages'][$map['wp_ids'][1] ?? $map['wp_ids'][0]] ?? null;

            return ProductCategory::create([
                'name' => $map['name'],
                'slug' => $map['slug'],
                'description' => $description,
                'featured_media_id' => $imagePage === null ? null : $this->firstContentImage((string) $imagePage['content']['rendered'])?->id,
                'status' => $this->status(),
                'sort_order' => 0,
            ]);
        });
        foreach (array_slice($map['wp_ids'], 1) as $mergedId) {
            if (isset($this->snapshot['pages'][$mergedId])) {
                $this->entry(self::SKIPPED, 'halaman', $this->source($this->snapshot['pages'][$mergedId]), '/produk/'.$map['slug'], 'Duplikat "Ragam Produk"; digabung ke kategori produk (gambar dipakai).');
            }
        }

        foreach ($this->config['products'] as $wpId => $productMap) {
            $source = $this->snapshot['pages'][$wpId] ?? null;
            if ($source === null) {
                $this->entry(self::FAILED, 'produk', "WP #{$wpId}", $productMap['slug'], 'Tidak ada di snapshot.');

                continue;
            }
            $rendered = (string) $source['content']['rendered'];
            $description = isset($productMap['description_match']) ? $this->segmentText($rendered, $productMap['description_match']) : null;

            $this->record("product:{$wpId}", Product::class, $productMap['slug'], 'produk', $source, '/produk/'.$map['slug'].'/'.$productMap['slug'], function () use ($source, $productMap, $rendered, $description, $category): Product {
                $images = array_values(array_filter(array_map(fn (string $url): ?Media => $this->upload($url), $this->contentImageUrls($rendered))));
                $images = collect($images)->unique('id')->values()->all();
                $featured = $this->attachment((int) $source['featured_media']) ?? ($images[0] ?? null);

                $product = Product::create([
                    'name' => $this->title($source),
                    'slug' => $productMap['slug'],
                    'sku' => null,
                    'excerpt' => $description,
                    'description' => $description === null ? null : '<p>'.e($description).'</p>',
                    'featured_media_id' => $featured?->id,
                    'status' => $this->status(),
                    'is_featured' => true,
                    'published_at' => $this->date($source),
                ]);
                if ($category !== null) {
                    $product->categories()->attach($category->id);
                }
                foreach ($images as $index => $media) {
                    $product->images()->create(['media_id' => $media->id, 'alt_text' => $product->name, 'sort_order' => $index, 'is_featured' => $featured?->id === $media->id]);
                }

                return $product;
            });

            if ($description === null) {
                $this->entry(self::NEEDS_OWNER_REVIEW, 'produk', $this->source($source), $productMap['slug'], 'Halaman lama hanya berisi gambar: deskripsi dan spesifikasi tidak tersedia (dibiarkan kosong).');
            } else {
                $this->entry(self::NEEDS_OWNER_REVIEW, 'produk', $this->source($source), $productMap['slug'], 'Spesifikasi produk tidak tersedia di sumber (dibiarkan kosong).');
            }
        }
    }

    // ---------------------------------------------------------------- manufacturing

    private function importManufacturing(): void
    {
        $order = 0;
        foreach ($this->config['manufacturing'] as $wpId => $map) {
            $source = $this->snapshot['pages'][$wpId] ?? null;
            if ($source === null) {
                $this->entry(self::FAILED, 'manufaktur', "WP #{$wpId}", $map['slug'], 'Tidak ada di snapshot.');

                continue;
            }
            $rendered = (string) $source['content']['rendered'];
            $sortOrder = $order++;

            $section = $this->record("section:{$wpId}", ManufacturingSection::class, $map['slug'], 'bagian manufaktur', $source, '/manufaktur/'.$map['slug'], function () use ($source, $map, $sortOrder): ManufacturingSection {
                $featured = $this->attachment((int) $source['featured_media']) ?? (isset($map['image']) ? $this->namedImage($map['image']) : null);

                return ManufacturingSection::create([
                    'title' => $this->title($source),
                    'slug' => $map['slug'],
                    'description' => null,
                    'featured_media_id' => $featured?->id,
                    'status' => $this->status(),
                    'sort_order' => $sortOrder,
                ]);
            });

            foreach ($map['items'] as $index => $item) {
                $description = $this->itemDescription($rendered, $item);
                $slug = Str::slug($item['title']);
                $this->record("section:{$wpId}:item:{$index}", ManufacturingItem::class, $slug, 'item manufaktur', $source, '/manufaktur/'.$map['slug'].'#'.$slug, function () use ($section, $item, $slug, $description, $index): ?ManufacturingItem {
                    if ($section === null) {
                        return null;
                    }
                    $model = ManufacturingItem::create([
                        'section_id' => $section->id,
                        'title' => $item['title'],
                        'slug' => $slug,
                        'description' => $description,
                        'status' => $this->status(),
                        'sort_order' => $index,
                    ]);
                    $attached = [];
                    foreach ($item['images'] ?? [] as $position => $name) {
                        $media = $this->namedImage($name);
                        if ($media !== null && ! in_array($media->id, $attached, true)) {
                            $model->media()->attach($media->id, ['caption' => null, 'sort_order' => $position]);
                            $attached[] = $media->id;
                        }
                    }

                    return $model;
                });

                if ($description === null) {
                    $this->entry(self::NEEDS_OWNER_REVIEW, 'item manufaktur', $this->source($source), $item['title'], 'Tidak ada teks deskripsi di sumber (hanya judul/gambar).');
                }
            }
        }

        $this->entry(self::NEEDS_OWNER_REVIEW, 'manufaktur', 'Mesin Cetak Tercanggih, Proses Pra Cetak, Sarana Pendukung', '-', 'Spesifikasi teknis (ukuran kertas, kecepatan, kapasitas genset) dikutip apa adanya dari website lama dan perlu dikonfirmasi masih berlaku.');
    }

    /**
     * @param  array{title: string, match: list<string>, as_list?: bool}  $item
     */
    private function itemDescription(string $rendered, array $item): ?string
    {
        $segments = $this->segments($rendered);

        if (($item['match'][0] ?? null) === '*list') {
            $texts = array_column(array_filter($segments, fn (array $segment): bool => $segment['tag'] === 'li'), 'text');

            return $texts === [] ? null : '<ul>'.implode('', array_map(fn (string $text): string => '<li>'.e($text).'</li>', $texts)).'</ul>';
        }

        foreach ($item['match'] as $needle) {
            $text = $this->segmentText($rendered, $needle);
            if ($text !== null) {
                return '<p>'.e($text).'</p>';
            }
        }

        return null;
    }

    // ---------------------------------------------------------------- posts

    private function importPosts(): void
    {
        $categoryMap = $this->config['article_category'];
        $category = $this->record('article_category', ArticleCategory::class, $categoryMap['slug'], 'kategori artikel', null, '/berita', fn (): ArticleCategory => ArticleCategory::create([
            'name' => $categoryMap['name'],
            'slug' => $categoryMap['slug'],
            'description' => null,
            'status' => ArticleCategory::STATUS_ACTIVE,
            'sort_order' => 0,
        ]), "{$categoryMap['name']} ({$categoryMap['wp_slug']})");

        foreach ($this->config['posts'] as $wpId => $map) {
            $source = $this->snapshot['posts'][$wpId] ?? null;
            if ($source === null) {
                $this->entry(self::FAILED, 'artikel', "WP #{$wpId}", $map['slug'], 'Tidak ada di snapshot.');

                continue;
            }
            $rendered = (string) $source['content']['rendered'];

            $this->record("post:{$wpId}", Article::class, $map['slug'], 'artikel', $source, '/berita/'.$map['slug'], function () use ($source, $map, $rendered, $category): ?Article {
                if ($category === null) {
                    return null;
                }

                return Article::create([
                    'article_category_id' => $category->id,
                    'author_id' => null,
                    'title' => $this->title($source),
                    'slug' => $map['slug'],
                    'excerpt' => $this->excerpt((string) ($source['excerpt']['rendered'] ?? '')),
                    'body' => $this->cleanHtml($rendered) ?? '<p></p>',
                    'featured_media_id' => $this->attachment((int) $source['featured_media'])?->id,
                    'status' => $this->status(),
                    'published_at' => $this->date($source),
                ]);
            });

            $figures = $this->figures($rendered);
            if ($figures === []) {
                continue;
            }
            $this->record("post:{$wpId}:gallery", Gallery::class, $map['slug'], 'galeri', $source, '/galeri/'.$map['slug'], function () use ($source, $map, $figures): Gallery {
                $items = [];
                foreach ($figures as $figure) {
                    $media = $this->upload($figure['url']);
                    if ($media !== null && ! in_array($media->id, array_column($items, 'media_id'), true)) {
                        $items[] = ['media_id' => $media->id, 'caption' => $figure['caption'], 'alt_text' => $figure['caption'] ?? $this->title($source)];
                    }
                }
                $gallery = Gallery::create([
                    'title' => $this->title($source),
                    'slug' => $map['slug'],
                    'description' => null,
                    'cover_media_id' => $items[0]['media_id'] ?? null,
                    'status' => $this->status(),
                    'sort_order' => 0,
                    'published_at' => $this->date($source),
                ]);
                foreach ($items as $position => $item) {
                    $gallery->items()->create([...$item, 'sort_order' => $position]);
                }

                return $gallery;
            }, 'Foto di dalam artikel "'.$this->title($source).'" ('.count($figures).')');
        }
    }

    // ---------------------------------------------------------------- menus

    private function importMenus(): void
    {
        foreach ($this->config['menus'] as $location => $entries) {
            $alreadyImported = collect($this->mapping)->keys()->contains(fn (string $key): bool => str_starts_with($key, "menu:{$location}:"));
            if ($alreadyImported) {
                $this->entry(self::SKIPPED, 'menu', $location, '-', 'Menu sudah diimpor sebelumnya.');

                continue;
            }
            if (! $this->commit) {
                $this->entry(self::DISCOVERED, 'menu', $location, count($entries).' item utama', 'Akan dibuat; item menu lain di lokasi ini akan dinonaktifkan (tidak dihapus).');

                continue;
            }

            $menu = Menu::query()->firstOrCreate(['location' => $location], [
                'name' => $location === 'header' ? 'Menu Utama' : 'Menu Footer',
                'slug' => $location === 'header' ? 'menu-utama' : 'menu-footer',
                'status' => Menu::STATUS_ACTIVE,
            ]);
            $deactivated = $menu->items()->where('is_active', true)->update(['is_active' => false]);
            $this->createMenuItems($menu, $location, $entries, null, '');
            $this->entry(self::IMPORTED, 'menu', $location, "menu #{$menu->id}", "Struktur dari menu WordPress; {$deactivated} item lama dinonaktifkan (tidak dihapus).");
        }
    }

    /**
     * @param  list<array{label: ?string, target: string, children?: list<array<string, mixed>>}>  $entries
     */
    private function createMenuItems(Menu $menu, string $location, array $entries, ?int $parentId, string $path): void
    {
        foreach ($entries as $index => $entry) {
            [$kind, $reference] = explode(':', $entry['target'], 2);
            $attributes = ['menu_id' => $menu->id, 'parent_id' => $parentId, 'target' => '_self', 'sort_order' => $index, 'is_active' => true];
            $label = $entry['label'];

            if ($kind === 'route') {
                $attributes['route_name'] = $reference;
            } elseif ($kind === 'page') {
                $page = $this->mapped("page:{$reference}");
                if ($page === null) {
                    $this->entry(self::FAILED, 'menu', $entry['target'], '-', 'Halaman tujuan tidak terimpor.');

                    continue;
                }
                $attributes['page_id'] = $page->getKey();
                $label ??= $this->config['pages'][(int) $reference]['menu_label'] ?? $page->title;
            } elseif ($kind === 'section') {
                $section = $this->mapped("section:{$reference}");
                if ($section === null) {
                    $this->entry(self::FAILED, 'menu', $entry['target'], '-', 'Bagian manufaktur tujuan tidak terimpor.');

                    continue;
                }
                $attributes['url'] = '/manufaktur/'.$section->slug;
                $label ??= $section->title;
            }

            $item = MenuItem::create([...$attributes, 'label' => (string) $label]);
            $key = "menu:{$location}:{$path}{$index}";
            $this->mapping[$key] = ['model' => MenuItem::class, 'id' => $item->id];

            if (! empty($entry['children'])) {
                $this->createMenuItems($menu, $location, $entry['children'], $item->id, "{$path}{$index}.");
            }
        }
    }

    // ---------------------------------------------------------------- redirects

    private function importRedirects(): void
    {
        $targets = [];
        foreach ($this->config['pages'] as $wpId => $map) {
            $targets[] = [$this->snapshot['pages'][$wpId] ?? null, "page:{$wpId}", '/'.$map['slug']];
        }
        foreach ($this->config['product_category']['wp_ids'] as $wpId) {
            $targets[] = [$this->snapshot['pages'][$wpId] ?? null, 'product_category', '/produk/'.$this->config['product_category']['slug']];
        }
        foreach ($this->config['products'] as $wpId => $map) {
            $targets[] = [$this->snapshot['pages'][$wpId] ?? null, "product:{$wpId}", '/produk/'.$this->config['product_category']['slug'].'/'.$map['slug']];
        }
        foreach ($this->config['manufacturing'] as $wpId => $map) {
            $targets[] = [$this->snapshot['pages'][$wpId] ?? null, "section:{$wpId}", '/manufaktur/'.$map['slug']];
        }
        foreach ($this->config['posts'] as $wpId => $map) {
            $targets[] = [$this->snapshot['posts'][$wpId] ?? null, "post:{$wpId}", '/berita/'.$map['slug']];
        }
        foreach ($this->config['skipped_pages'] as $wpId => $map) {
            if ($map['redirect_to'] !== null) {
                $targets[] = [$this->snapshot['pages'][$wpId] ?? null, null, $map['redirect_to']];
            }
        }

        foreach ($targets as [$source, $requiredKey, $newPath]) {
            if ($source === null) {
                continue;
            }
            $oldPath = (string) parse_url((string) $source['link'], PHP_URL_PATH);
            if ($oldPath === '' || $oldPath === '/' || UrlNormalizer::normalize(rtrim($oldPath, '/')) === UrlNormalizer::normalize(rtrim($newPath, '/'))) {
                $this->entry(self::SKIPPED, 'redirect', $oldPath ?: '/', $newPath, 'URL lama sama dengan URL baru; tidak perlu redirect.');

                continue;
            }
            if (RedirectRules::oldUrlError($oldPath) !== null) {
                $this->entry(self::NEEDS_OWNER_REVIEW, 'redirect', $oldPath, $newPath, (string) RedirectRules::oldUrlError($oldPath));

                continue;
            }
            if (RedirectRules::duplicateError($oldPath, 'GET', null) !== null) {
                $this->entry(self::SKIPPED, 'redirect', $oldPath, $newPath, 'Redirect untuk URL ini sudah ada; tidak diubah.');

                continue;
            }
            if ($requiredKey !== null && $this->commit && $this->mapped($requiredKey) === null) {
                $this->entry(self::FAILED, 'redirect', $oldPath, $newPath, 'Konten tujuan tidak terimpor.');

                continue;
            }
            if (! $this->commit) {
                $this->entry(self::DISCOVERED, 'redirect', $oldPath, $newPath, '301 akan dibuat ('.($this->publish ? 'aktif' : 'nonaktif').').');

                continue;
            }

            $redirect = Redirect::create(['old_url' => $oldPath, 'new_url' => $newPath, 'method' => 'GET', 'status_code' => 301, 'is_active' => $this->publish]);
            $this->mapping["redirect:{$oldPath}"] = ['model' => Redirect::class, 'id' => $redirect->id];
            $this->entry(self::IMPORTED, 'redirect', $oldPath, $newPath, '301 '.($this->publish ? 'aktif' : 'nonaktif (aktifkan setelah konten terbit)'));
        }
    }

    // ---------------------------------------------------------------- media

    /**
     * Imports attachments not linked to any content, so every original image stays available in the Media Library.
     */
    private function importRemainingMedia(): void
    {
        foreach (array_keys($this->snapshot['media']) as $id) {
            if (isset($this->mapping["media:{$id}"]) || isset($this->plannedMedia["media:{$id}"])) {
                continue;
            }
            $this->attachment($id, 'Tidak dipakai konten mana pun; tersedia di Media Library.');
        }
    }

    private function attachment(int $id, string $note = ''): ?Media
    {
        if ($id <= 0 || ! isset($this->snapshot['media'][$id])) {
            return null;
        }
        $attachment = $this->snapshot['media'][$id];
        $relative = $this->uploadRelativePath((string) $attachment['source_url']);
        $caption = trim(html_entity_decode(strip_tags((string) ($attachment['caption']['rendered'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $alt = trim((string) ($attachment['alt_text'] ?? '')) ?: trim(html_entity_decode((string) ($attachment['title']['rendered'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $this->storeMedia("media:{$id}", $relative, (string) $attachment['source_url'], $alt, $caption === '' || str_starts_with($caption, 'http') ? null : $caption, $note);
    }

    /**
     * Resolves an upload URL from page content (any size variant) to its original file and imports it.
     */
    private function upload(string $url): ?Media
    {
        $url = $this->absoluteUrl($url);
        if (isset($this->urlIndex[$url])) {
            return $this->attachment($this->urlIndex[$url]);
        }
        $name = $this->normaliseName($url);
        if (isset($this->nameIndex[$name])) {
            return $this->attachment($this->nameIndex[$name]);
        }

        $relative = $this->uploadRelativePath($url);
        if ($relative !== null && is_file($this->snapshotPath('uploads/'.$relative))) {
            return $this->storeMedia('upload:'.$relative, $relative, $url, '', null);
        }
        if (isset($this->fileIndex[$name])) {
            $relative = Str::after($this->fileIndex[$name], $this->snapshotPath('uploads/'));

            return $this->storeMedia('upload:'.$relative, $relative, $url, '', null);
        }

        $this->entry(self::FAILED, 'media', $url, '-', 'Gambar tidak dapat diakses di website lama (tidak ada di snapshot).');

        return null;
    }

    private function namedImage(string $fileName): ?Media
    {
        $name = $this->normaliseName($fileName);
        if (isset($this->nameIndex[$name])) {
            return $this->attachment($this->nameIndex[$name]);
        }
        if (isset($this->fileIndex[$name])) {
            $relative = Str::after($this->fileIndex[$name], $this->snapshotPath('uploads/'));

            return $this->storeMedia('upload:'.$relative, $relative, $fileName, '', null);
        }

        $this->entry(self::FAILED, 'media', $fileName, '-', 'File gambar tidak ditemukan di snapshot.');

        return null;
    }

    private function firstContentImage(string $html): ?Media
    {
        foreach ($this->contentImageUrls($html) as $url) {
            $media = $this->upload($url);
            if ($media !== null) {
                return $media;
            }
        }

        return null;
    }

    private function storeMedia(string $key, ?string $relative, string $sourceUrl, string $alt, ?string $caption, string $note = ''): ?Media
    {
        $existing = $this->mapped($key);
        if ($existing instanceof Media) {
            return $existing;
        }

        $path = $relative === null ? null : $this->snapshotPath('uploads/'.$relative);
        if ($path === null || ! is_file($path)) {
            $this->entry(self::FAILED, 'media', $sourceUrl, '-', 'Gambar tidak dapat diakses di website lama (tidak ada di snapshot).');

            return null;
        }
        if (filesize($path) > MediaLibrary::MAX_KILOBYTES * 1024) {
            $this->entry(self::FAILED, 'media', $sourceUrl, '-', 'Ukuran file melebihi batas Media Library ('.MediaLibrary::MAX_KILOBYTES.' KB).');

            return null;
        }

        $checksumKey = 'checksum:'.hash_file('sha256', $path);
        $duplicate = $this->mapped($checksumKey);
        if ($duplicate instanceof Media) {
            $this->mapping[$key] = ['model' => Media::class, 'id' => $duplicate->id];

            return $duplicate;
        }

        if (! $this->commit) {
            if (! isset($this->plannedMedia[$checksumKey])) {
                $this->entry(self::DISCOVERED, 'media', $sourceUrl, '-', trim('Akan disimpan ke Media Library. '.$note));
            }
            $this->plannedMedia[$key] = true;
            $this->plannedMedia[$checksumKey] = true;

            return null;
        }

        try {
            $media = $this->mediaLibrary->store(new UploadedFile($path, basename($path), null, null, true), null);
        } catch (MediaRuleViolation $violation) {
            $this->entry(self::FAILED, 'media', $sourceUrl, '-', 'Ditolak Media Library: '.$violation->getMessage());

            return null;
        }
        $media->update(['alt_text' => Str::limit($alt, 191, '') ?: null, 'caption' => $caption === null ? null : Str::limit($caption, 500, '')]);

        $this->mapping[$key] = ['model' => Media::class, 'id' => $media->id];
        $this->mapping[$checksumKey] = ['model' => Media::class, 'id' => $media->id];
        $this->entry(self::IMPORTED, 'media', $sourceUrl, "media #{$media->id}", $note);

        return $media;
    }

    private function buildMediaIndexes(): void
    {
        $this->urlIndex = [];
        $this->nameIndex = [];
        foreach ($this->snapshot['media'] as $id => $media) {
            $urls = [(string) $media['source_url']];
            foreach ($media['media_details']['sizes'] ?? [] as $size) {
                $urls[] = (string) ($size['source_url'] ?? '');
            }
            foreach (array_filter($urls) as $url) {
                $this->urlIndex[$this->absoluteUrl($url)] ??= $id;
            }
            $this->nameIndex[$this->normaliseName((string) $media['source_url'])] ??= $id;
        }

        $this->fileIndex = [];
        $root = $this->snapshotPath('uploads');
        if (is_dir($root)) {
            foreach (File::allFiles($root) as $file) {
                $this->fileIndex[$this->normaliseName($file->getFilename())] ??= str_replace('\\', '/', $file->getPathname());
            }
        }
    }

    /**
     * File name without extension, WordPress size suffix (-300x225), edit suffix (-e1588727053759) or Elementor hash.
     */
    private function normaliseName(string $urlOrName): string
    {
        $path = (string) (parse_url($urlOrName, PHP_URL_PATH) ?: $urlOrName);
        $name = Str::lower(pathinfo(rawurldecode($path), PATHINFO_FILENAME));
        if (str_contains($path, '/elementor/thumbs/')) {
            $name = (string) preg_replace('/-[a-z0-9]{20,}$/', '', $name);
        }
        do {
            $previous = $name;
            $name = (string) preg_replace(['/-\d+x\d+$/', '/-e\d{9,}$/'], '', $name);
        } while ($name !== $previous);

        return $name;
    }

    // ---------------------------------------------------------------- html helpers

    /**
     * Upload URLs in content order; an image wrapped in a link to its full-size file uses the link.
     *
     * @return list<string>
     */
    private function contentImageUrls(string $html): array
    {
        $urls = [];
        preg_match_all('#<a\b[^>]*href="([^"]+)"[^>]*>\s*(?:<img\b[^>]*src="([^"]+)"[^>]*>)?#i', $html, $links, PREG_SET_ORDER);
        $wrapped = [];
        foreach ($links as $link) {
            if (($link[2] ?? '') !== '' && $this->uploadRelativePath($link[1]) !== null) {
                $wrapped[$link[2]] = $link[1];
            }
        }
        preg_match_all('#<img\b[^>]*src="([^"]+)"#i', $html, $images);
        foreach ($images[1] as $src) {
            $url = $wrapped[$src] ?? $src;
            if ($this->uploadRelativePath($url) !== null) {
                $urls[] = html_entity_decode($url);
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Images with their figure caption, in content order (used for article photo galleries).
     *
     * @return list<array{url: string, caption: ?string}>
     */
    private function figures(string $html): array
    {
        $figures = [];
        $seen = [];
        preg_match_all('#<figure\b[^>]*>(.*?)</figure>|<img\b[^>]*>#is', $html, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $block = $match[0];
            if (! preg_match('#<img\b[^>]*src="([^"]+)"#i', $block, $image)) {
                continue;
            }
            $url = html_entity_decode($image[1]);
            if (isset($seen[$this->normaliseName($url)]) || $this->uploadRelativePath($url) === null) {
                continue;
            }
            $seen[$this->normaliseName($url)] = true;
            $caption = preg_match('#<figcaption[^>]*>(.*?)</figcaption>#is', $block, $captionMatch)
                ? trim(html_entity_decode(strip_tags($captionMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
                : '';
            $figures[] = ['url' => $url, 'caption' => $caption === '' ? null : $this->fixTypos(Str::limit($caption, 500, ''))];
        }

        return $figures;
    }

    /**
     * Shortcodes, images, figures and theme markup are removed; headings are mapped to the allowed levels;
     * the result passes the CMS sanitizer and empty paragraphs are dropped.
     */
    private function cleanHtml(string $html): ?string
    {
        $html = (string) preg_replace('#<figure\b.*?</figure>#is', '', $html);
        $html = (string) preg_replace('#<img\b[^>]*>#i', '', $html);
        $html = (string) preg_replace('/\[\/?[a-z_][a-z0-9_-]*(?:\s[^\]]*)?\]/i', '', $html);
        $html = (string) preg_replace(['#<h1\b[^>]*>#i', '#</h1>#i', '#<h[56]\b[^>]*>#i', '#</h[56]>#i'], ['<h2>', '</h2>', '<h3>', '</h3>'], $html);
        $html = $this->fixTypos($html);

        $clean = HtmlSanitizer::clean($html);
        if ($clean === null) {
            return null;
        }
        $clean = (string) preg_replace('#<a\b[^>]*>\s*</a>#i', '', $clean);
        $clean = (string) preg_replace('#<(p|h2|h3|h4|li)>(\s|&nbsp;|\x{00A0}|<br\s*/?>)*</\1>#iu', '', $clean);
        $clean = (string) preg_replace('#<ul>\s*</ul>#i', '', $clean);
        $clean = trim((string) preg_replace('/\s{2,}/u', ' ', $clean));

        return $clean === '' ? null : $clean;
    }

    /**
     * Text blocks (paragraphs, list items, headings) of the cleaned content, in order.
     *
     * @return list<array{tag: string, text: string}>
     */
    private function segments(string $html): array
    {
        $clean = $this->cleanHtml($html);
        if ($clean === null) {
            return [];
        }
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$clean.'</div>', LIBXML_NONET | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $segments = [];
        foreach ((new DOMXPath($document))->query('//p | //li | //h2 | //h3 | //h4') ?: [] as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $text = trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $node->textContent)));
            if ($text !== '') {
                $segments[] = ['tag' => $node->tagName, 'text' => $text];
            }
        }

        return $segments;
    }

    private function segmentText(string $html, string $needle): ?string
    {
        foreach ($this->segments($html) as $segment) {
            if (str_starts_with(Str::lower($segment['text']), Str::lower($this->fixTypos($needle)))) {
                return $segment['text'];
            }
        }

        return null;
    }

    private function fixTypos(string $text): string
    {
        foreach ($this->config['typo_fixes'] as $typo => $fix) {
            $count = 0;
            $text = str_replace($typo, $fix, $text, $count);
            if ($count > 0) {
                $this->typoCorrections[$typo] = true;
            }
        }

        return $text;
    }

    private function excerpt(string $html): ?string
    {
        $text = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $text = trim((string) preg_replace(['/\s*(Read More|lanjutkan »?)\s*$/u', '/\s+/u'], ['', ' '], str_replace("\u{00A0}", ' ', $text)));

        return $text === '' ? null : $this->fixTypos(Str::limit($text, 497));
    }

    // ---------------------------------------------------------------- record helpers

    /**
     * Creates one CMS record unless it was imported before (mapping) or its slug is taken by another record.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<string, mixed>|null  $source
     * @param  callable(): ?TModel  $create
     * @return TModel|null
     */
    private function record(string $key, string $modelClass, string $slug, string $type, ?array $source, string $target, callable $create, ?string $sourceLabel = null): ?Model
    {
        $label = $sourceLabel ?? ($source === null ? $key : $this->source($source));
        $existing = $this->mapped($key);
        if ($existing !== null) {
            $this->entry(self::SKIPPED, $type, $label, $target, "Sudah diimpor sebelumnya (ID {$existing->getKey()}); tidak diubah.");

            return $existing;
        }

        $query = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true) ? $modelClass::withTrashed() : $modelClass::query();
        $taken = $query->where('slug', $slug)->first();
        if ($taken !== null) {
            $this->entry(self::FAILED, $type, $label, $target, "Slug \"{$slug}\" sudah dipakai record lain (ID {$taken->getKey()}); tidak ditimpa.");

            return null;
        }

        if (! $this->commit) {
            $this->entry(self::DISCOVERED, $type, $label, $target, 'Akan diimpor ('.($this->publish ? 'terbit' : 'draf').').');

            return null;
        }

        try {
            $model = DB::transaction(fn () => $create());
        } catch (Throwable $exception) {
            $this->entry(self::FAILED, $type, $label, $target, 'Gagal disimpan: '.$exception->getMessage());

            return null;
        }
        if ($model === null) {
            $this->entry(self::FAILED, $type, $label, $target, 'Induk tidak tersedia.');

            return null;
        }

        $this->mapping[$key] = ['model' => $model::class, 'id' => (int) $model->getKey()];
        $this->entry(self::IMPORTED, $type, $label, $target, ($this->publish ? 'Terbit' : 'Draf')." (ID {$model->getKey()}).");

        return $model;
    }

    private function mapped(string $key): ?Model
    {
        $entry = $this->mapping[$key] ?? null;

        return $entry === null ? null : $entry['model']::query()->find($entry['id']);
    }

    private function status(): string
    {
        return $this->publish ? 'published' : 'draft';
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function date(array $source): ?Carbon
    {
        $gmt = (string) ($source['date_gmt'] ?? '');

        return $gmt === '' ? null : Carbon::parse($gmt, 'UTC');
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function title(array $source): string
    {
        $title = trim(html_entity_decode(strip_tags((string) ($source['title']['rendered'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return Str::limit($this->fixTypos($title), 191, '') ?: '(tanpa judul)';
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function source(array $source): string
    {
        return '#'.$source['id'].' '.$this->title($source).' ('.parse_url((string) $source['link'], PHP_URL_PATH).')';
    }

    private function readableCase(string $value): string
    {
        $value = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $value !== '' && $value === mb_strtoupper($value) ? mb_convert_case(mb_strtolower($value), MB_CASE_TITLE) : $value;
    }

    private function appearsInSource(string $value): bool
    {
        foreach ([...$this->snapshot['pages'], ...$this->snapshot['posts']] as $item) {
            if (str_contains(strip_tags((string) $item['content']['rendered']), $value)) {
                return true;
            }
        }

        return false;
    }

    private function entry(string $status, string $type, string $source, string $target, string $note): void
    {
        $this->entries[] = compact('status', 'type', 'source', 'target', 'note');
    }

    /**
     * @return array<string, int>
     */
    private function summary(): array
    {
        $summary = [];
        foreach ($this->entries as $entry) {
            $key = "{$entry['status']} | {$entry['type']}";
            $summary[$key] = ($summary[$key] ?? 0) + 1;
        }
        ksort($summary);

        return $summary;
    }

    // ---------------------------------------------------------------- snapshot & files

    private function loadSnapshot(): void
    {
        foreach (self::COLLECTIONS as $collection) {
            $items = $this->readJson("{$collection}.json");
            if ($items === null) {
                throw new RuntimeException("Snapshot belum ada ({$collection}.json). Jalankan dulu dengan --fetch.");
            }
            $this->snapshot[$collection] = [];
            foreach ($items as $item) {
                $this->snapshot[$collection][(int) $item['id']] = $item;
            }
        }
    }

    private function loadMapping(): void
    {
        $this->mapping = [];
        $path = $this->config['work_path'].'/mapping.json';
        $stored = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
        foreach (is_array($stored) ? $stored : [] as $key => $entry) {
            if (is_array($entry) && isset($entry['model'], $entry['id']) && is_a($entry['model'], Model::class, true) && $entry['model']::query()->whereKey($entry['id'])->exists()) {
                $this->mapping[$key] = ['model' => $entry['model'], 'id' => (int) $entry['id']];
            }
        }
    }

    private function saveMapping(): void
    {
        File::ensureDirectoryExists($this->config['work_path']);
        ksort($this->mapping);
        File::put($this->config['work_path'].'/mapping.json', json_encode($this->mapping, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function writeLog(): string
    {
        $directory = $this->config['work_path'].'/logs';
        File::ensureDirectoryExists($directory);
        $path = $directory.'/'.now()->format('Ymd-His').($this->commit ? '-commit' : '-dry-run').'.json';
        File::put($path, json_encode([
            'ran_at' => now()->toIso8601String(),
            'mode' => $this->commit ? 'commit' : 'dry-run',
            'publish' => $this->publish,
            'summary' => $this->summary(),
            'entries' => $this->entries,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $path;
    }

    /**
     * @return array<mixed>|null
     */
    private function readJson(string $name): ?array
    {
        $path = $this->snapshotPath($name);
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($data) ? $data : null;
    }

    private function snapshotPath(string $relative): string
    {
        return str_replace('\\', '/', rtrim($this->config['snapshot_path'], '/\\')).'/'.$relative;
    }

    /**
     * @return list<string>
     */
    private function uploadUrls(string $html): array
    {
        preg_match_all('#(?:src|href)="([^"]*/wp-content/uploads/[^"]+)"#i', $html, $matches);

        return array_map(fn (string $url): string => $this->absoluteUrl(html_entity_decode($url)), $matches[1]);
    }

    /**
     * Path below wp-content/uploads for a URL on the source site, or null for anything else (no traversal).
     */
    private function uploadRelativePath(string $url): ?string
    {
        $url = $this->absoluteUrl($url);
        $base = rtrim($this->config['source_url'], '/');
        $host = parse_url($base, PHP_URL_HOST);
        if (parse_url($url, PHP_URL_HOST) !== $host) {
            return null;
        }
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        if (! str_contains($path, '/wp-content/uploads/')) {
            return null;
        }
        $relative = Str::after($path, '/wp-content/uploads/');
        if ($relative === '' || str_contains($relative, '..') || str_contains($relative, '\\') || ! preg_match('/\.(jpe?g|png|webp|gif)$/i', $relative)) {
            return null;
        }

        return $relative;
    }

    private function absoluteUrl(string $url): string
    {
        $url = trim(html_entity_decode($url));
        if (str_starts_with($url, '//')) {
            return 'https:'.$url;
        }
        if (str_starts_with($url, '/')) {
            return rtrim($this->config['source_url'], '/').$url;
        }

        return (string) preg_replace('#^http://#i', 'https://', $url);
    }

    private function http(): PendingRequest
    {
        $request = Http::withHeaders(['User-Agent' => $this->config['user_agent']]);

        return $this->caBundle === null ? $request : $request->withOptions(['verify' => $this->caBundle]);
    }

    /**
     * @param  array<string, int|string>  $query
     */
    private function get(string $url, array $query = []): Response
    {
        $response = $this->http()->withHeaders(['Accept' => 'application/json, text/html'])
            ->timeout(60)
            ->get($url, $query);

        if (! $response->successful()) {
            throw new RuntimeException("Gagal mengambil {$url} (HTTP {$response->status()}).");
        }

        return $response;
    }
}
