<?php

namespace Tests\Feature;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Media;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WordPressImportTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $workDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->workDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'wxr-'.bin2hex(random_bytes(4));
        mkdir($this->workDirectory.'/uploads/2024/05', 0777, true);
        file_put_contents($this->workDirectory.'/uploads/2024/05/mesin.png', base64_decode(self::PNG_BASE64));
        file_put_contents($this->workDirectory.'/export.xml', $this->wxr());
    }

    protected function tearDown(): void
    {
        @unlink($this->workDirectory.'/uploads/2024/05/mesin.png');
        @rmdir($this->workDirectory.'/uploads/2024/05');
        @rmdir($this->workDirectory.'/uploads/2024');
        @rmdir($this->workDirectory.'/uploads');
        @unlink($this->workDirectory.'/export.xml');
        @rmdir($this->workDirectory);

        parent::tearDown();
    }

    #[Test]
    public function a_dry_run_reports_without_writing_anything(): void
    {
        $this->artisan('app:import-wordpress', ['file' => $this->workDirectory.'/export.xml'])
            ->expectsOutputToContain('DRY RUN')
            ->assertSuccessful();

        $this->assertSame(0, Page::query()->count());
        $this->assertSame(0, Article::query()->count());
        $this->assertSame(0, Redirect::query()->count());
        $this->assertSame(0, Media::query()->count());
    }

    #[Test]
    public function commit_imports_drafts_with_sanitised_html_seo_media_and_inactive_redirects(): void
    {
        $this->artisan('app:import-wordpress', [
            'file' => $this->workDirectory.'/export.xml',
            '--uploads' => $this->workDirectory.'/uploads',
            '--commit' => true,
        ])->assertSuccessful();

        $page = Page::query()->where('slug', 'tentang-kami')->sole();
        $this->assertSame(PublicationStatus::Draft, $page->status, 'Nothing is published automatically.');
        $this->assertSame('<p>Paragraf satu.</p><p>Paragraf dua<br>baris kedua.</p>', $page->body);
        $this->assertSame('2024-05-01 03:00:00', $page->published_at->format('Y-m-d H:i:s'));
        $this->assertNotNull($page->featured_media_id);
        $this->assertSame('Judul SEO lama', SeoMetadata::query()->where('seoable_type', 'page')->where('seoable_id', $page->id)->value('meta_title'));

        $article = Article::query()->where('slug', 'kunjungan-pabrik')->sole();
        $this->assertSame(PublicationStatus::Draft, $article->status);
        $this->assertSame('<p>Isi <strong>berita</strong>.</p>', $article->body, 'Scripts, block comments and shortcodes are removed.');
        $this->assertSame('kabar-perusahaan', $article->category->slug);
        $this->assertSame(['pameran'], $article->tags()->pluck('slug')->all());

        $this->assertSame(1, ArticleCategory::query()->count());
        $this->assertSame(0, Page::query()->where('slug', 'sample-page')->count());
        $this->assertSame(0, Page::query()->where('slug', 'produk')->count(), 'Reserved system slugs are not imported.');

        $redirects = Redirect::query()->orderBy('old_url')->get();
        $this->assertSame(['/2024/05/kunjungan-pabrik/', '/about-us/'], $redirects->pluck('old_url')->all());
        $this->assertSame(['/berita/kunjungan-pabrik', '/tentang-kami'], $redirects->pluck('new_url')->all());
        $this->assertFalse($redirects->contains('is_active', true), 'Redirects stay inactive until the content is published.');

        $this->assertDatabaseHas('activity_logs', ['action' => 'wordpress.imported']);
        $this->get('/tentang-kami')->assertNotFound();
    }

    #[Test]
    public function rerunning_never_overwrites_existing_content(): void
    {
        Page::factory()->create(['slug' => 'tentang-kami', 'title' => 'Versi CMS', 'body' => '<p>Jangan ditimpa</p>']);

        $this->artisan('app:import-wordpress', ['file' => $this->workDirectory.'/export.xml', '--commit' => true])
            ->expectsOutputToContain('slug sudah ada')
            ->assertSuccessful();
        $this->artisan('app:import-wordpress', ['file' => $this->workDirectory.'/export.xml', '--commit' => true])->assertSuccessful();

        $this->assertSame('<p>Jangan ditimpa</p>', Page::query()->where('slug', 'tentang-kami')->value('body'));
        $this->assertSame(1, Article::query()->count());
        $this->assertSame(1, Redirect::query()->count());
    }

    #[Test]
    public function invalid_files_and_external_entities_are_rejected(): void
    {
        file_put_contents($this->workDirectory.'/bukan.xml', 'ini bukan xml');
        $this->artisan('app:import-wordpress', ['file' => $this->workDirectory.'/bukan.xml'])->assertFailed();
        $this->artisan('app:import-wordpress', ['file' => $this->workDirectory.'/tidak-ada.xml'])->assertFailed();

        $secret = $this->workDirectory.'/rahasia.txt';
        file_put_contents($secret, 'RAHASIA-LOKAL');
        $xxe = '<?xml version="1.0"?><!DOCTYPE rss [<!ENTITY x SYSTEM "file:///'.str_replace('\\', '/', $secret).'">]>'
            .'<rss xmlns:wp="http://wordpress.org/export/1.2/" xmlns:content="http://purl.org/rss/1.0/modules/content/"><channel><item>'
            .'<title>&x;</title><link>https://lama.example/xxe/</link><content:encoded>&lt;p&gt;Isi&lt;/p&gt;</content:encoded>'
            .'<wp:post_name>xxe</wp:post_name><wp:post_type>page</wp:post_type><wp:status>publish</wp:status></item></channel></rss>';
        file_put_contents($this->workDirectory.'/xxe.xml', $xxe);

        $this->artisan('app:import-wordpress', ['file' => $this->workDirectory.'/xxe.xml', '--commit' => true])->assertSuccessful();
        $this->assertStringNotContainsString('RAHASIA-LOKAL', (string) Page::query()->value('title'));

        @unlink($secret);
        @unlink($this->workDirectory.'/bukan.xml');
        @unlink($this->workDirectory.'/xxe.xml');
    }

    private function wxr(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
  <title>Situs Lama</title>
  <item>
    <title>Mesin</title>
    <link>https://lama.example/mesin/</link>
    <wp:post_id>10</wp:post_id>
    <wp:post_type>attachment</wp:post_type>
    <wp:status>inherit</wp:status>
    <wp:post_name>mesin</wp:post_name>
    <wp:attachment_url>https://lama.example/wp-content/uploads/2024/05/mesin.png</wp:attachment_url>
  </item>
  <item>
    <title>Tentang Kami</title>
    <link>https://lama.example/about-us/</link>
    <content:encoded><![CDATA[<!-- wp:paragraph -->Paragraf satu.

Paragraf dua
baris kedua.<!-- /wp:paragraph -->]]></content:encoded>
    <excerpt:encoded><![CDATA[]]></excerpt:encoded>
    <wp:post_id>2</wp:post_id>
    <wp:post_date_gmt>2024-05-01 03:00:00</wp:post_date_gmt>
    <wp:post_name>tentang-kami</wp:post_name>
    <wp:status>publish</wp:status>
    <wp:post_type>page</wp:post_type>
    <wp:postmeta><wp:meta_key>_thumbnail_id</wp:meta_key><wp:meta_value>10</wp:meta_value></wp:postmeta>
    <wp:postmeta><wp:meta_key>_yoast_wpseo_title</wp:meta_key><wp:meta_value>Judul SEO lama</wp:meta_value></wp:postmeta>
  </item>
  <item>
    <title>Kunjungan Pabrik</title>
    <link>https://lama.example/2024/05/kunjungan-pabrik/</link>
    <content:encoded><![CDATA[<p>Isi <strong>berita</strong>.<script>alert(1)</script>[gallery ids="1,2"]</p>]]></content:encoded>
    <wp:post_id>3</wp:post_id>
    <wp:post_date_gmt>2024-05-02 01:00:00</wp:post_date_gmt>
    <wp:post_name>kunjungan-pabrik</wp:post_name>
    <wp:status>publish</wp:status>
    <wp:post_type>post</wp:post_type>
    <category domain="category" nicename="kabar-perusahaan"><![CDATA[Kabar Perusahaan]]></category>
    <category domain="post_tag" nicename="pameran"><![CDATA[Pameran]]></category>
  </item>
  <item>
    <title>Sample Page</title>
    <link>https://lama.example/sample-page/</link>
    <content:encoded><![CDATA[Demo]]></content:encoded>
    <wp:post_name>sample-page</wp:post_name>
    <wp:status>publish</wp:status>
    <wp:post_type>page</wp:post_type>
  </item>
  <item>
    <title>Produk</title>
    <link>https://lama.example/produk/</link>
    <content:encoded><![CDATA[Daftar produk]]></content:encoded>
    <wp:post_name>produk</wp:post_name>
    <wp:status>publish</wp:status>
    <wp:post_type>page</wp:post_type>
  </item>
  <item>
    <title>Spam</title>
    <link>https://lama.example/?p=99</link>
    <wp:post_name>spam</wp:post_name>
    <wp:status>trash</wp:status>
    <wp:post_type>post</wp:post_type>
  </item>
</channel>
</rss>
XML;
    }
}
