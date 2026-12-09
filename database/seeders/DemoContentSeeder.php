<?php

namespace Database\Seeders;

use App\Enums\RfqStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\ArticleTag;
use App\Models\ContactMessage;
use App\Models\Gallery;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Rfq;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Local-only demo content so the public site and admin can be previewed before real content exists.
 *
 * Not called from DatabaseSeeder. Run explicitly: php artisan db:seed --class=DemoContentSeeder
 * Every record is visibly marked as an example ("Contoh", slug prefix "contoh-") and contains no
 * company facts, products, capacities, certifications or technical specifications (hard constraint 14).
 */
class DemoContentSeeder extends Seeder
{
    public const SLUG_PREFIX = 'contoh-';

    private const ALLOWED_DATABASE = 'intansejati_dev';

    private const NOTICE = '<p><em>Konten ini adalah data contoh untuk melihat tampilan website. Bukan informasi resmi PT Intan Sejati dan harus diganti sebelum website diluncurkan.</em></p>';

    /**
     * @var list<array{int, int, int}>
     */
    private const PALETTE = [
        [30, 64, 175], [14, 116, 144], [21, 128, 61], [180, 83, 9],
        [107, 33, 168], [190, 18, 60], [71, 85, 105], [3, 105, 161],
    ];

    private int $imageCounter = 0;

    public function run(): void
    {
        $this->guardEnvironment();

        if (Product::withTrashed()->where('slug', 'like', self::SLUG_PREFIX.'%')->exists()) {
            $this->command?->warn('Data contoh sudah ada. Seeder dilewati (tidak ada yang diubah).');

            return;
        }

        DB::transaction(function (): void {
            $products = $this->seedProducts();
            $this->seedManufacturing();
            $this->seedArticles();
            $this->seedGalleries();
            $aboutPage = $this->seedPages();
            $this->seedMenus($aboutPage);
            $this->seedRfqs($products);
            $this->seedContactMessages();
        });

        $this->command?->info('Data contoh berhasil dibuat ('.$this->imageCounter.' gambar placeholder).');
    }

    /**
     * Refuses to run anywhere except the local development database.
     */
    private function guardEnvironment(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        if (! app()->environment('local') || $database !== self::ALLOWED_DATABASE) {
            throw new RuntimeException('DemoContentSeeder hanya boleh dijalankan di APP_ENV=local dengan database '.self::ALLOWED_DATABASE.'.');
        }
    }

    /**
     * @return list<Product>
     */
    private function seedProducts(): array
    {
        $products = [];
        $productNumber = 0;

        foreach (['A', 'B', 'C'] as $categoryIndex => $letter) {
            $category = ProductCategory::create([
                'name' => "Contoh Kategori {$letter}",
                'slug' => self::SLUG_PREFIX.'kategori-'.Str::lower($letter),
                'description' => "Deskripsi contoh untuk kategori {$letter}.",
                'featured_media_id' => $this->createImage("kategori-{$letter}")->id,
                'status' => 'published',
                'sort_order' => $categoryIndex,
            ]);

            foreach (range(1, 3) as $position) {
                $productNumber++;
                $media = [$this->createImage("produk-{$productNumber}-1"), $this->createImage("produk-{$productNumber}-2")];

                $product = Product::create([
                    'name' => "Contoh Produk {$productNumber}",
                    'slug' => self::SLUG_PREFIX."produk-{$productNumber}",
                    'sku' => sprintf('CONTOH-%03d', $productNumber),
                    'excerpt' => "Ringkasan singkat untuk contoh produk {$productNumber}.",
                    'description' => self::NOTICE.$this->paragraphs("contoh produk {$productNumber}"),
                    'featured_media_id' => $media[0]->id,
                    'status' => 'published',
                    'is_featured' => $position === 1 || $productNumber === 5,
                    'published_at' => now()->subDays(30 - $productNumber),
                ]);
                $product->categories()->attach($category->id);

                foreach ($media as $index => $image) {
                    $product->images()->create([
                        'media_id' => $image->id,
                        'caption' => 'Gambar contoh '.($index + 1),
                        'alt_text' => "Gambar placeholder contoh produk {$productNumber}",
                        'sort_order' => $index,
                        'is_featured' => $index === 0,
                    ]);
                }

                foreach (range(1, 3) as $specIndex) {
                    $product->specifications()->create([
                        'label' => "Parameter contoh {$specIndex}",
                        'value' => (string) ($specIndex * 10),
                        'unit' => 'satuan',
                        'sort_order' => $specIndex,
                    ]);
                }

                $products[] = $product;
            }
        }

        return $products;
    }

    private function seedManufacturing(): void
    {
        foreach (range(1, 3) as $sectionNumber) {
            $section = ManufacturingSection::create([
                'title' => "Contoh Bagian Manufaktur {$sectionNumber}",
                'slug' => self::SLUG_PREFIX."manufaktur-{$sectionNumber}",
                'description' => "Deskripsi contoh untuk bagian manufaktur {$sectionNumber}.",
                'featured_media_id' => $this->createImage("manufaktur-{$sectionNumber}")->id,
                'status' => 'published',
                'sort_order' => $sectionNumber,
            ]);

            foreach (range(1, 3) as $itemNumber) {
                $item = ManufacturingItem::create([
                    'section_id' => $section->id,
                    'title' => "Contoh Item {$sectionNumber}.{$itemNumber}",
                    'slug' => self::SLUG_PREFIX."item-{$sectionNumber}-{$itemNumber}",
                    'description' => "Keterangan contoh untuk item {$sectionNumber}.{$itemNumber}.",
                    'status' => 'published',
                    'sort_order' => $itemNumber,
                ]);
                $item->media()->attach($this->createImage("item-{$sectionNumber}-{$itemNumber}")->id, [
                    'caption' => 'Gambar contoh',
                    'sort_order' => 0,
                ]);
            }
        }
    }

    private function seedArticles(): void
    {
        $categories = collect(['Berita', 'Kegiatan'])->map(fn (string $name, int $index): ArticleCategory => ArticleCategory::create([
            'name' => "Contoh {$name}",
            'slug' => self::SLUG_PREFIX.Str::slug($name),
            'description' => null,
            'status' => ArticleCategory::STATUS_ACTIVE,
            'sort_order' => $index,
        ]));

        $tags = collect(['Contoh Tag Satu', 'Contoh Tag Dua', 'Contoh Tag Tiga'])->map(fn (string $name): ArticleTag => ArticleTag::create([
            'name' => $name,
            'slug' => Str::slug($name),
        ]));

        foreach (range(1, 6) as $articleNumber) {
            $article = Article::create([
                'article_category_id' => $categories[$articleNumber % 2]->id,
                'author_id' => null,
                'title' => "Contoh Artikel {$articleNumber}",
                'slug' => self::SLUG_PREFIX."artikel-{$articleNumber}",
                'excerpt' => "Ringkasan contoh artikel {$articleNumber} untuk melihat tampilan daftar berita.",
                'body' => self::NOTICE.$this->paragraphs("contoh artikel {$articleNumber}"),
                'featured_media_id' => $this->createImage("artikel-{$articleNumber}")->id,
                'status' => 'published',
                'published_at' => now()->subDays($articleNumber * 4),
            ]);
            $article->tags()->attach($tags->take(($articleNumber % 3) + 1)->pluck('id')->all());
        }
    }

    private function seedGalleries(): void
    {
        foreach (range(1, 2) as $galleryNumber) {
            $cover = $this->createImage("galeri-{$galleryNumber}-sampul");

            $gallery = Gallery::create([
                'title' => "Contoh Galeri {$galleryNumber}",
                'slug' => self::SLUG_PREFIX."galeri-{$galleryNumber}",
                'description' => "Deskripsi contoh galeri {$galleryNumber}.",
                'cover_media_id' => $cover->id,
                'status' => 'published',
                'sort_order' => $galleryNumber,
                'published_at' => now()->subDays($galleryNumber * 7),
            ]);

            foreach (range(1, 6) as $index) {
                $gallery->items()->create([
                    'media_id' => $index === 1 ? $cover->id : $this->createImage("galeri-{$galleryNumber}-{$index}")->id,
                    'caption' => "Foto contoh {$index}",
                    'alt_text' => "Gambar placeholder galeri {$galleryNumber} nomor {$index}",
                    'sort_order' => $index,
                ]);
            }
        }
    }

    private function seedPages(): Page
    {
        return Page::create([
            'title' => 'Contoh Halaman Tentang Kami',
            'slug' => self::SLUG_PREFIX.'tentang-kami',
            'excerpt' => 'Halaman contoh untuk melihat tampilan halaman statis.',
            'body' => self::NOTICE.$this->paragraphs('halaman contoh ini'),
            'template' => 'default',
            'status' => 'published',
            'featured_media_id' => $this->createImage('halaman-tentang')->id,
            'published_at' => now()->subDays(60),
        ]);
    }

    private function seedMenus(Page $aboutPage): void
    {
        $occupied = Menu::query()->whereIn('location', ['header', 'footer'])->pluck('location')->all();

        if (! in_array('header', $occupied, true)) {
            $header = Menu::create(['name' => 'Contoh Menu Utama', 'slug' => self::SLUG_PREFIX.'menu-utama', 'location' => 'header', 'status' => Menu::STATUS_ACTIVE]);
            $routes = ['home' => 'Beranda', 'products.index' => 'Produk', 'manufacturing.index' => 'Manufaktur', 'news.index' => 'Berita', 'gallery.index' => 'Galeri', 'contact' => 'Kontak'];
            $sort = 0;
            foreach ($routes as $routeName => $label) {
                $header->items()->create(['label' => $label, 'route_name' => $routeName, 'target' => '_self', 'sort_order' => $sort++, 'is_active' => true]);
            }
            $header->items()->create(['label' => 'Tentang', 'page_id' => $aboutPage->id, 'target' => '_self', 'sort_order' => $sort, 'is_active' => true]);
        }

        if (! in_array('footer', $occupied, true)) {
            $footer = Menu::create(['name' => 'Contoh Menu Footer', 'slug' => self::SLUG_PREFIX.'menu-footer', 'location' => 'footer', 'status' => Menu::STATUS_ACTIVE]);
            $footer->items()->create(['label' => 'Tentang', 'page_id' => $aboutPage->id, 'target' => '_self', 'sort_order' => 0, 'is_active' => true]);
            $footer->items()->create(['label' => 'Minta Penawaran', 'route_name' => 'rfq.create', 'target' => '_self', 'sort_order' => 1, 'is_active' => true]);
            $footer->items()->create(['label' => 'Kontak', 'route_name' => 'contact', 'target' => '_self', 'sort_order' => 2, 'is_active' => true]);
        }
    }

    /**
     * @param  list<Product>  $products
     */
    private function seedRfqs(array $products): void
    {
        $statuses = [RfqStatus::New, RfqStatus::New, RfqStatus::Reviewed, RfqStatus::InProgress, RfqStatus::Quoted];

        foreach ($statuses as $index => $status) {
            $number = $index + 1;
            $rfq = Rfq::create([
                'rfq_number' => Str::lower(str_replace('-', '', (string) Str::uuid())),
                'company_name' => "PT Contoh Pelanggan {$number}",
                'contact_name' => "Pelanggan Contoh {$number}",
                'email' => "pelanggan{$number}@example.com",
                'phone' => sprintf('0800000000%02d', $number),
                'country' => 'Indonesia',
                'message' => "Pesan contoh permintaan penawaran nomor {$number}.",
                'status' => $status,
                'requested_at' => now()->subDays(10 - $number),
            ]);
            $rfq->update(['rfq_number' => sprintf('RFQ-%d-%06d', $rfq->requested_at->year, $rfq->id)]);

            $product = $products[$index % count($products)];
            $rfq->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_sku' => $product->sku,
                'quantity' => 100 * $number,
                'unit' => 'pcs',
            ]);
        }
    }

    private function seedContactMessages(): void
    {
        foreach (range(1, 3) as $number) {
            ContactMessage::create([
                'name' => "Pengunjung Contoh {$number}",
                'email' => "pengunjung{$number}@example.com",
                'subject' => "Contoh pertanyaan {$number}",
                'message' => "Isi pesan contoh nomor {$number} untuk melihat tampilan kotak masuk.",
                'status' => 'new',
            ]);
        }
    }

    private function paragraphs(string $subject): string
    {
        return "<h2>Gambaran umum</h2><p>Paragraf contoh yang menjelaskan {$subject}. Teks ini hanya pengisi tempat untuk melihat tata letak, ukuran huruf, dan jarak antarparagraf.</p>"
            .'<p>Paragraf contoh kedua. Ganti seluruh teks ini dengan konten resmi yang sudah diverifikasi owner.</p>'
            .'<ul><li>Poin contoh pertama</li><li>Poin contoh kedua</li><li>Poin contoh ketiga</li></ul>';
    }

    /**
     * Writes a gradient PNG placeholder (no GD needed) to the public disk and registers it in the media table.
     */
    private function createImage(string $name): Media
    {
        [$red, $green, $blue] = self::PALETTE[$this->imageCounter % count(self::PALETTE)];
        $this->imageCounter++;

        $width = 1200;
        $height = 800;
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $shade = 1 - ($y / $height) * 0.45;
            $raw .= "\0".str_repeat(chr((int) ($red * $shade)).chr((int) ($green * $shade)).chr((int) ($blue * $shade)), $width);
        }

        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', (string) gzcompress($raw, 9))
            .$chunk('IEND', '');

        $storedName = self::SLUG_PREFIX.$name.'-'.Str::lower(Str::random(8)).'.png';
        $path = 'media/contoh/'.$storedName;
        Storage::disk('public')->put($path, $png);

        return Media::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => self::SLUG_PREFIX.$name.'.png',
            'stored_name' => $storedName,
            'mime_type' => 'image/png',
            'size_bytes' => strlen($png),
            'checksum' => hash('sha256', $png),
            'alt_text' => 'Gambar placeholder contoh',
            'caption' => null,
            'width' => $width,
            'height' => $height,
            'uploaded_by' => null,
        ]);
    }
}
