<?php

namespace App\Services;

use App\Enums\PublicationStatus;
use App\Exceptions\MediaRuleViolation;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleTag;
use App\Models\Media;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use App\Support\ContentSlug;
use App\Support\HtmlSanitizer;
use App\Support\RedirectRules;
use App\Support\UrlNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;

/**
 * Imports a WordPress WXR export file (09 §Mapping awal). Reads a local file only; WordPress itself is never contacted.
 *
 * Safety rules:
 * - everything is created as DRAFT; nothing is published automatically (company facts need review, 09 §Tahapan 4-6);
 * - existing slugs are never overwritten (the item is skipped and reported);
 * - redirects for old URLs are created INACTIVE, to be activated once the new content is published;
 * - HTML passes the CMS sanitizer; comments, authors and demo/template pages are not imported;
 * - images are taken only from a local copy of wp-content/uploads and go through the Media Library checks.
 */
class WordPressImporter
{
    private const NS = [
        'wp' => 'http://wordpress.org/export/1.2/',
        'content' => 'http://purl.org/rss/1.0/modules/content/',
        'excerpt' => 'http://wordpress.org/export/1.2/excerpt/',
    ];

    /** Typical theme/demo pages that the migration plan says not to import (09 §Halaman yang tidak direkomendasikan). */
    private const SKIPPED_SLUG_PATTERNS = ['/^sample-page$/', '/^(full-width|template|shortcodes?|pricing|demo)(-|$)/'];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var list<string> */
    private array $notes = [];

    public function __construct(private readonly MediaLibrary $mediaLibrary, private readonly ActivityLogger $activityLogger) {}

    /**
     * @return array{counts: array<string, int>, notes: list<string>}
     */
    public function import(string $path, bool $commit, ?string $uploadsDirectory = null): array
    {
        $this->counts = [];
        $this->notes = [];
        $channel = $this->load($path);

        $attachments = $this->attachmentsById($channel);
        $items = $channel->channel->item ?? [];

        foreach ($items as $item) {
            $wp = $item->children(self::NS['wp']);
            $type = (string) $wp->post_type;
            $status = (string) $wp->status;

            if (! in_array($type, ['page', 'post'], true)) {
                if ($type !== 'attachment') {
                    $this->count("dilewati: tipe {$type}");
                }

                continue;
            }
            if (! in_array($status, ['publish', 'draft', 'private', 'pending'], true)) {
                $this->count("dilewati: status {$status}");

                continue;
            }

            $slug = $this->slugFor($item);
            if ($slug === null) {
                $this->note("Dilewati (slug tidak valid): \"{$this->title($item)}\"");
                $this->count('dilewati: slug tidak valid');

                continue;
            }
            foreach (self::SKIPPED_SLUG_PATTERNS as $pattern) {
                if (preg_match($pattern, $slug) === 1) {
                    $this->note("Dilewati (halaman demo/template): /{$slug}");
                    $this->count('dilewati: demo/template');

                    continue 2;
                }
            }

            $type === 'page'
                ? $this->importPage($item, $slug, $commit, $attachments, $uploadsDirectory)
                : $this->importPost($item, $slug, $commit, $attachments, $uploadsDirectory);
        }

        if ($commit) {
            $this->activityLogger->log('wordpress.imported', null, ['counts' => $this->counts, 'file' => basename($path)]);
        }

        ksort($this->counts);

        return ['counts' => $this->counts, 'notes' => $this->notes];
    }

    /**
     * @param  array<string, string>  $attachments
     */
    private function importPage(SimpleXMLElement $item, string $slug, bool $commit, array $attachments, ?string $uploadsDirectory): void
    {
        if (in_array($slug, ContentSlug::RESERVED_TOP_LEVEL, true)) {
            $this->note("Dilewati (slug halaman dicadangkan sistem): /{$slug}; perlu dipetakan manual");
            $this->count('dilewati: slug dicadangkan');

            return;
        }
        if (Page::withTrashed()->where('slug', $slug)->exists()) {
            $this->note("Dilewati (slug sudah ada): /{$slug}");
            $this->count('dilewati: slug sudah ada');

            return;
        }

        $this->count('halaman');
        if (! $commit) {
            return;
        }

        DB::transaction(function () use ($item, $slug, $attachments, $uploadsDirectory): void {
            $page = Page::create([
                'title' => Str::limit($this->title($item), 191, ''),
                'slug' => $slug,
                'excerpt' => $this->excerpt($item),
                'body' => $this->body($item),
                'template' => 'default',
                'status' => PublicationStatus::Draft,
                'published_at' => $this->publishedAt($item),
                'featured_media_id' => $this->featuredMedia($item, $attachments, $uploadsDirectory)?->id,
            ]);

            $this->importSeo($item, $page);
            $this->createRedirect($item, route('page.show', $slug, false));
        });
    }

    /**
     * @param  array<string, string>  $attachments
     */
    private function importPost(SimpleXMLElement $item, string $slug, bool $commit, array $attachments, ?string $uploadsDirectory): void
    {
        if (Article::withTrashed()->where('slug', $slug)->exists()) {
            $this->note("Dilewati (slug artikel sudah ada): /berita/{$slug}");
            $this->count('dilewati: slug sudah ada');

            return;
        }

        $this->count('artikel');
        if (! $commit) {
            return;
        }

        DB::transaction(function () use ($item, $slug, $attachments, $uploadsDirectory): void {
            [$categoryName, $categorySlug] = $this->firstTerm($item, 'category') ?? ['Berita', 'berita'];
            $category = ArticleCategory::withTrashed()->firstOrCreate(['slug' => $categorySlug], [
                'name' => Str::limit($categoryName, 191, ''),
                'status' => ArticleCategory::STATUS_ACTIVE,
            ]);
            if ($category->wasRecentlyCreated) {
                $this->count('kategori artikel baru');
            }
            if ($category->trashed()) {
                $category->restore();
            }

            $article = Article::create([
                'article_category_id' => $category->id,
                'author_id' => null,
                'title' => Str::limit($this->title($item), 191, ''),
                'slug' => $slug,
                'excerpt' => $this->excerpt($item),
                'body' => $this->body($item) ?? '<p></p>',
                'status' => PublicationStatus::Draft,
                'published_at' => $this->publishedAt($item),
                'featured_media_id' => $this->featuredMedia($item, $attachments, $uploadsDirectory)?->id,
            ]);

            $tagIds = [];
            foreach ($item->category as $term) {
                if ((string) $term['domain'] !== 'post_tag') {
                    continue;
                }
                $tagSlug = ContentSlug::make((string) $term['nicename'] ?: (string) $term);
                if ($tagSlug === '') {
                    continue;
                }
                $tag = ArticleTag::withTrashed()->firstOrCreate(['slug' => $tagSlug], ['name' => Str::limit(trim((string) $term), 191, '')]);
                if (! $tag->trashed()) {
                    $tagIds[] = $tag->id;
                }
            }
            $article->tags()->sync(array_unique($tagIds));

            $this->importSeo($item, $article);
            $this->createRedirect($item, route('news.show', $slug, false));
        });
    }

    private function load(string $path): SimpleXMLElement
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("File tidak ditemukan atau tidak dapat dibaca: {$path}");
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($path, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA | LIBXML_COMPACT);
        libxml_use_internal_errors($previous);

        if ($xml === false || ! isset($xml->channel)) {
            throw new RuntimeException('File bukan ekspor WordPress (WXR) yang valid.');
        }

        return $xml;
    }

    /**
     * @return array<string, string> attachment post id => original file URL
     */
    private function attachmentsById(SimpleXMLElement $xml): array
    {
        $map = [];
        foreach ($xml->channel->item ?? [] as $item) {
            $wp = $item->children(self::NS['wp']);
            if ((string) $wp->post_type === 'attachment' && (string) $wp->attachment_url !== '') {
                $map[(string) $wp->post_id] = (string) $wp->attachment_url;
            }
        }

        return $map;
    }

    private function slugFor(SimpleXMLElement $item): ?string
    {
        $slug = ContentSlug::make(rawurldecode((string) $item->children(self::NS['wp'])->post_name) ?: $this->title($item));

        return preg_match(ContentSlug::PATTERN, $slug) === 1 ? $slug : null;
    }

    private function title(SimpleXMLElement $item): string
    {
        return trim(html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?: '(tanpa judul)';
    }

    private function excerpt(SimpleXMLElement $item): ?string
    {
        $excerpt = trim(strip_tags((string) $item->children(self::NS['excerpt'])->encoded));

        return $excerpt === '' ? null : Str::limit($excerpt, 500, '');
    }

    /**
     * Block comments are removed, classic-editor line breaks become paragraphs, then the CMS sanitizer runs.
     */
    private function body(SimpleXMLElement $item): ?string
    {
        $raw = (string) $item->children(self::NS['content'])->encoded;
        $raw = (string) preg_replace('/<!--.*?-->/s', '', $raw);
        $raw = (string) preg_replace('/\[(\/?)[a-z_][\w-]*[^\]]*\]/i', '', $raw);

        if (! preg_match('/<(p|h[1-6]|ul|ol|table|blockquote|div)\b/i', $raw)) {
            $paragraphs = array_filter(array_map('trim', preg_split('/\n\s*\n/', $raw) ?: []));
            $raw = implode('', array_map(fn (string $paragraph): string => '<p>'.preg_replace('/\R/', '<br>', $paragraph).'</p>', $paragraphs));
        }

        $droppedImages = preg_match_all('/<img\b/i', $raw);
        if ($droppedImages > 0) {
            $this->note("Gambar di dalam isi \"{$this->title($item)}\" ({$droppedImages}) tidak dibawa; tambahkan lewat Media Library bila diperlukan");
        }

        return HtmlSanitizer::clean($raw);
    }

    private function publishedAt(SimpleXMLElement $item): ?Carbon
    {
        $wp = $item->children(self::NS['wp']);
        $gmt = (string) $wp->post_date_gmt;
        if ((string) $wp->status !== 'publish' || $gmt === '' || str_starts_with($gmt, '0000')) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d H:i:s', $gmt, 'UTC') ?: null;
    }

    /**
     * @return array{0: string, 1: string}|null [name, slug] of the first term in the domain
     */
    private function firstTerm(SimpleXMLElement $item, string $domain): ?array
    {
        foreach ($item->category as $term) {
            if ((string) $term['domain'] === $domain) {
                $slug = ContentSlug::make((string) $term['nicename'] ?: (string) $term);
                if ($slug !== '' && $slug !== 'uncategorized') {
                    return [trim((string) $term), $slug];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $attachments
     */
    private function featuredMedia(SimpleXMLElement $item, array $attachments, ?string $uploadsDirectory): ?Media
    {
        $thumbnailId = $this->meta($item, '_thumbnail_id');
        if ($thumbnailId === null || ! isset($attachments[$thumbnailId])) {
            return null;
        }
        if ($uploadsDirectory === null) {
            $this->count('gambar utama belum dibawa (tanpa --uploads)');

            return null;
        }

        $relative = Str::after((string) parse_url($attachments[$thumbnailId], PHP_URL_PATH), '/wp-content/uploads/');
        $root = realpath($uploadsDirectory);
        $file = $root === false ? false : realpath($root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, rawurldecode($relative)));

        if ($file === false || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            $this->note("Gambar tidak ditemukan di folder uploads: {$relative}");
            $this->count('gambar tidak ditemukan');

            return null;
        }

        try {
            $media = $this->mediaLibrary->store(new UploadedFile($file, basename($file), null, null, true), null);
            $this->count('gambar diimpor');

            return $media;
        } catch (MediaRuleViolation $violation) {
            $this->note("Gambar ditolak Media Library ({$relative}): {$violation->getMessage()}");
            $this->count('gambar ditolak');

            return null;
        }
    }

    private function importSeo(SimpleXMLElement $item, Page|Article $model): void
    {
        $values = array_filter([
            'meta_title' => Str::limit((string) $this->meta($item, '_yoast_wpseo_title'), 191, ''),
            'meta_description' => Str::limit((string) $this->meta($item, '_yoast_wpseo_metadesc'), 500, ''),
        ]);
        if ($values === []) {
            return;
        }

        SeoMetadata::create(['seoable_type' => $model->getMorphClass(), 'seoable_id' => $model->getKey(), ...$values]);
        $this->count('SEO dari Yoast');
    }

    /**
     * Inactive 301 from the old permalink path to the new URL; activate after the content is reviewed and published.
     */
    private function createRedirect(SimpleXMLElement $item, string $newPath): void
    {
        $oldPath = (string) parse_url((string) $item->link, PHP_URL_PATH);
        $query = (string) parse_url((string) $item->link, PHP_URL_QUERY);
        $oldUrl = $query !== '' ? $oldPath.'?'.$query : $oldPath;

        if ($oldUrl === '' || RedirectRules::oldUrlError($oldUrl) !== null
            || UrlNormalizer::normalize(rtrim($oldUrl, '/')) === UrlNormalizer::normalize(rtrim($newPath, '/'))) {
            return;
        }
        if (RedirectRules::duplicateError($oldUrl, 'GET', null) !== null) {
            $this->note("Redirect untuk {$oldUrl} sudah ada; tidak diubah");

            return;
        }

        Redirect::create(['old_url' => $oldUrl, 'new_url' => $newPath, 'method' => 'GET', 'status_code' => 301, 'is_active' => false]);
        $this->count('redirect (nonaktif)');
    }

    private function meta(SimpleXMLElement $item, string $key): ?string
    {
        foreach ($item->children(self::NS['wp'])->postmeta as $meta) {
            if ((string) $meta->meta_key === $key) {
                $value = trim((string) $meta->meta_value);

                return $value === '' ? null : $value;
            }
        }

        return null;
    }

    private function count(string $key): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + 1;
    }

    private function note(string $note): void
    {
        $this->notes[] = $note;
    }
}
