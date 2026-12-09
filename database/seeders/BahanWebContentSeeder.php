<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Gallery;
use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Local-only preview content built from the photos in the owner's "Bahan web" folder.
 *
 * Not called from DatabaseSeeder. Run explicitly: php artisan db:seed --class=BahanWebContentSeeder
 * The folder holds photos only, so titles come from file/folder names and what the photos show; descriptions
 * stay a "waiting for official data" note and no specification, capacity or certification is written
 * (hard constraint 14). Demo records ("contoh-") are archived, not deleted.
 */
class BahanWebContentSeeder extends Seeder
{
    private const ALLOWED_DATABASE = 'intansejati_dev';

    private const SOURCE_FOLDER = 'Bahan web';

    private const MEDIA_FOLDER = 'media/bahan-web';

    private const PENDING_NOTE = '<p><em>Foto dari materi website perusahaan. Deskripsi resmi belum tersedia dan menunggu data dari owner.</em></p>';

    /**
     * @var array<string, Media> source path => imported media
     */
    private array $importedMedia = [];

    public function run(): void
    {
        $database = (string) DB::connection()->getDatabaseName();
        if (! app()->environment('local') || $database !== self::ALLOWED_DATABASE) {
            throw new RuntimeException('BahanWebContentSeeder hanya boleh dijalankan di APP_ENV=local dengan database '.self::ALLOWED_DATABASE.'.');
        }

        if (Media::query()->where('path', 'like', self::MEDIA_FOLDER.'/%')->exists()) {
            $this->command?->warn('Konten dari Bahan web sudah ada. Seeder dilewati (tidak ada yang diubah).');

            return;
        }

        DB::transaction(function (): void {
            $this->archiveDemoContent();
            $this->seedProducts();
            $this->seedManufacturing();
            $this->seedGalleries();
            $this->importImage('intansejatilogo3.png', 'Logo PT Intan Sejati');
        });

        $this->command?->info('Konten dari Bahan web dibuat ('.count($this->importedMedia).' foto diimpor).');
    }

    /**
     * Hides the placeholder records so they do not mix with real photos. Nothing is deleted.
     */
    private function archiveDemoContent(): void
    {
        $prefix = DemoContentSeeder::SLUG_PREFIX.'%';

        foreach ([Product::class, ProductCategory::class, ManufacturingSection::class, ManufacturingItem::class, Article::class, Gallery::class, Page::class] as $model) {
            $model::query()->where('slug', 'like', $prefix)->update(['status' => 'archived']);
        }
    }

    private function seedProducts(): void
    {
        $catalogue = [
            'Buku & Majalah' => [
                'Buku' => ['berbagai_buku.jpg', 'Bahan web/buku_01.jpg', 'Bahan web/buku_anak.jpg', 'Bahan web/buku_cerita.jpg', 'Bahan web/buku_akuntansi.jpg', 'Bahan web/buku_design_rumah.jpg', 'IMG_20200509_103836-01.jpeg'],
                'Buku Hardcover' => ['berbagai_hardcover_tumb-300x225.jpg'],
                'Sticker Book' => ['Bahan web/sticker_book.jpg'],
                'Majalah' => ['Bahan web/majalah.jpg', 'Bahan web/majalah_02.jpg', 'Bahan web/majalah_03.jpg', 'IMG_20200509_111140-01.jpeg'],
            ],
            'Produk Cetak Lainnya' => [
                'Agenda' => ['agenda_tumb-300x225.jpg'],
                'Paper Bag' => ['paperbag_tumbjpg-300x225.jpg'],
                'Alat Peraga' => ['berbagai_alat_peraga_tumb-300x225.jpg'],
            ],
        ];
        $featured = ['Buku', 'Majalah', 'Agenda', 'Paper Bag'];

        $categoryOrder = 0;
        foreach ($catalogue as $categoryName => $products) {
            $firstImage = $products[array_key_first($products)][0];
            $category = ProductCategory::create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
                'description' => null,
                'featured_media_id' => $this->importImage($firstImage, $categoryName)->id,
                'status' => 'published',
                'sort_order' => $categoryOrder++,
            ]);

            foreach ($products as $productName => $images) {
                $media = array_map(fn (string $image): Media => $this->importImage($image, $productName), $images);

                $product = Product::create([
                    'name' => $productName,
                    'slug' => Str::slug($productName),
                    'sku' => null,
                    'excerpt' => null,
                    'description' => self::PENDING_NOTE,
                    'featured_media_id' => $media[0]->id,
                    'status' => 'published',
                    'is_featured' => in_array($productName, $featured, true),
                    'published_at' => now(),
                ]);
                $product->categories()->attach($category->id);

                foreach ($media as $index => $image) {
                    $product->images()->create([
                        'media_id' => $image->id,
                        'caption' => null,
                        'alt_text' => $productName,
                        'sort_order' => $index,
                        'is_featured' => $index === 0,
                    ]);
                }
            }
        }
    }

    private function seedManufacturing(): void
    {
        $sections = [
            'Mesin Cetak' => [
                'Heidelberg Speedmaster XL 105' => ['heidelberg_xl_105-600x330.jpg', 'picture/XL 105.jpg', 'picture/mesin xl 105/PicT657.jpg', 'picture/mesin xl 105/Foto0726 - Copy.jpg'],
                'CD 102' => ['picture/mesin cd 102/CD_102_isk.jpg', 'picture/mesin cd 102/CD_102.JPG', 'picture/mesin cd 102/CD_102 (2).JPG', 'picture/mesin cd 102/CD_102 (3).JPG'],
                'SM 102' => ['picture/misn 102/SM 102A.jpg', 'picture/misn 102/SM 102B.jpg', 'picture/102.jpg'],
                'SM 102 1 Warna' => ['picture/mesin 102 1 warna/SM_102_isk.jpg', 'picture/mesin 102 1 warna/IMG_6150.jpg', 'picture/mesin 102 1 warna/Foto0804.jpg'],
                'SM 52 4 Warna' => ['picture/mesin 52/mesin_52A_4warna_isk.jpg', 'picture/mesin 52/IMG_6144.jpg', 'picture/mesin 52/Foto0885.jpg'],
                'Speedmaster 52 1 Warna' => ['picture/speedmaster 52_1warna_isk.jpg'],
            ],
            'Pra-cetak' => [
                'Mesin Plat' => ['mesin_plat-600x330.jpg'],
            ],
            'Finishing' => [
                'Jahit Kawat' => ['picture/finishing/Jahit Kawat.jpg'],
                'Lipat' => ['picture/finishing/lipat.jpg'],
                'Potong 115' => ['picture/finishing/Potong 115.jpg'],
                'Mesin Finishing' => ['picture/finishing/mesin_finishing_isk.jpg', 'mesin_finishing_2-600x330.jpg'],
            ],
            'Gudang & Bahan Baku' => [
                'Ketersediaan Bahan Baku' => ['ketersediaan-bahan-baku_isk.jpg'],
                'Gudang' => ['picture/gudang/DSCN0598.JPG', 'picture/gudang/DSCN0602.JPG'],
            ],
        ];

        $sectionOrder = 0;
        foreach ($sections as $sectionTitle => $items) {
            $firstImage = $items[array_key_first($items)][0];
            $section = ManufacturingSection::create([
                'title' => $sectionTitle,
                'slug' => Str::slug($sectionTitle),
                'description' => null,
                'featured_media_id' => $this->importImage($firstImage, $sectionTitle)->id,
                'status' => 'published',
                'sort_order' => $sectionOrder++,
            ]);

            $itemOrder = 0;
            foreach ($items as $itemTitle => $images) {
                $item = ManufacturingItem::create([
                    'section_id' => $section->id,
                    'title' => $itemTitle,
                    'slug' => Str::slug($itemTitle),
                    'description' => null,
                    'status' => 'published',
                    'sort_order' => $itemOrder++,
                ]);

                foreach ($images as $index => $image) {
                    $item->media()->attach($this->importImage($image, $itemTitle)->id, ['caption' => null, 'sort_order' => $index]);
                }
            }
        }
    }

    private function seedGalleries(): void
    {
        $galleries = [
            'Gedung' => ['intan_sejati_klaten_depan-02.jpeg', 'picture/depan_01.jpg', 'picture/depan_02.jpg', 'picture/gedung depan.jpg'],
            'Hasil Cetak' => [
                'ragam_produk_terbaik-1.jpg', 'IMG_20200509_103836-01.jpeg', 'IMG_20200509_104034-01.jpeg', 'IMG_20200509_104311-01.jpeg',
                'IMG_20200509_104522-01.jpeg', 'IMG_20200509_104635-01.jpeg', 'IMG_20200509_105236-02_ed.jpg', 'IMG_20200509_111140-01.jpeg',
                'IMG_20200509_111222-01.jpeg', 'IMG_20200509_111253-01.jpeg',
            ],
            'Mesin Cetak' => ['mesin_cetak_tercanggih_isk.jpg', 'picture/XL 105.jpg', 'picture/102.jpg', 'picture/PicT747.jpg', 'picture/IMG_6200.jpg', 'picture/DSC_0337.JPG'],
            'Finishing' => [
                'picture/finishing/IMG_3234.jpg', 'picture/finishing/IMG_3256.jpg', 'picture/finishing/IMG_3260.jpg', 'picture/finishing/IMG_3268.jpg',
                'picture/finishing/IMG_6020.jpg', 'picture/finishing/IMG_6022.jpg', 'picture/finishing/IMG_6032.jpg', 'picture/finishing/IMG_6182.jpg',
                'picture/finishing/IMG_6188.jpg', 'picture/finishing/Untitled-1.jpg',
            ],
            'Gudang & Bahan Baku' => [
                'ketersediaan-bahan-baku_isk.jpg', 'picture/gudang/DSCN0598.JPG', 'picture/gudang/DSCN0602.JPG', 'picture/gudang/DSCN0606.JPG',
                'picture/gudang/DSCN0610.JPG', 'picture/gudang/DSCN0614.JPG', 'picture/gudang/DSCN0618.JPG',
            ],
        ];

        $order = 0;
        foreach ($galleries as $title => $images) {
            $media = array_map(fn (string $image): Media => $this->importImage($image, $title), $images);

            $gallery = Gallery::create([
                'title' => $title,
                'slug' => Str::slug($title),
                'description' => null,
                'cover_media_id' => $media[0]->id,
                'status' => 'published',
                'sort_order' => $order++,
                'published_at' => now(),
            ]);

            foreach ($media as $index => $image) {
                $gallery->items()->create([
                    'media_id' => $image->id,
                    'caption' => null,
                    'alt_text' => $title,
                    'sort_order' => $index,
                ]);
            }
        }
    }

    /**
     * Copies one photo from the source folder to the public disk and registers it once in the media table.
     * The original file is only read, never moved or changed.
     */
    private function importImage(string $relativePath, string $altText): Media
    {
        if (isset($this->importedMedia[$relativePath])) {
            return $this->importedMedia[$relativePath];
        }

        $source = base_path(self::SOURCE_FOLDER.'/'.$relativePath);
        $dimensions = is_file($source) ? getimagesize($source) : false;
        if ($dimensions === false || ! in_array($dimensions['mime'], ['image/jpeg', 'image/png'], true)) {
            throw new RuntimeException("Foto tidak ditemukan atau bukan JPG/PNG: {$relativePath}");
        }

        $contents = (string) file_get_contents($source);
        $extension = $dimensions['mime'] === 'image/png' ? 'png' : 'jpg';
        $storedName = Str::slug(pathinfo($relativePath, PATHINFO_FILENAME)).'-'.Str::lower(Str::random(8)).'.'.$extension;
        $path = self::MEDIA_FOLDER.'/'.$storedName;
        Storage::disk('public')->put($path, $contents);

        return $this->importedMedia[$relativePath] = Media::create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => basename($relativePath),
            'stored_name' => $storedName,
            'mime_type' => $dimensions['mime'],
            'size_bytes' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'alt_text' => $altText,
            'caption' => null,
            'width' => $dimensions[0],
            'height' => $dimensions[1],
            'uploaded_by' => null,
        ]);
    }
}
