<?php

namespace App\Services;

use App\Exceptions\MediaRuleViolation;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Public media library (spec 23 §4.23, 22 §5).
 *
 * - Accepted: JPEG, PNG, WebP up to 5 MB (D36). Type is detected from file content, never from the extension.
 * - Stored on the public disk as media/YYYY/MM/<40 random chars>.<ext>; the client file name is display-only.
 * - Deletion is refused while any of the 10 referencing columns points at the media;
 *   the DB row is removed first, then the file (a failed file delete leaves an orphan for the prune command).
 */
class MediaLibrary
{
    public const DISK = 'public';

    public const MAX_KILOBYTES = 5120;

    public const MAX_DIMENSION = 10000;

    /**
     * @var array<int, array{ext: string, mime: string}>
     */
    private const ALLOWED_TYPES = [
        IMAGETYPE_JPEG => ['ext' => 'jpg', 'mime' => 'image/jpeg'],
        IMAGETYPE_PNG => ['ext' => 'png', 'mime' => 'image/png'],
        IMAGETYPE_WEBP => ['ext' => 'webp', 'mime' => 'image/webp'],
    ];

    /**
     * Columns that reference media.id: [table, column, label]. Keep in sync with spec 23 §5.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private const REFERENCES = [
        ['product_images', 'media_id', 'Gambar produk'],
        ['gallery_items', 'media_id', 'Item galeri'],
        ['manufacturing_item_media', 'media_id', 'Media manufacturing'],
        ['pages', 'featured_media_id', 'Gambar utama halaman'],
        ['product_categories', 'featured_media_id', 'Gambar kategori produk'],
        ['products', 'featured_media_id', 'Gambar utama produk'],
        ['manufacturing_sections', 'featured_media_id', 'Gambar section manufacturing'],
        ['articles', 'featured_media_id', 'Gambar utama artikel'],
        ['galleries', 'cover_media_id', 'Sampul galeri'],
        ['seo_metadata', 'og_image_id', 'Gambar Open Graph SEO'],
    ];

    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * @return array<string, string> mime => extension, for validation rules and UI hints
     */
    public static function allowedTypes(): array
    {
        return collect(self::ALLOWED_TYPES)->mapWithKeys(fn (array $type): array => [$type['mime'] => $type['ext']])->all();
    }

    public function store(UploadedFile $file, ?User $uploader): Media
    {
        $realPath = $file->getRealPath();
        $info = $realPath !== false ? @getimagesize($realPath) : false;

        if ($info === false || ! isset(self::ALLOWED_TYPES[$info[2]])) {
            throw new MediaRuleViolation('File bukan gambar JPG, PNG, atau WebP yang valid.');
        }

        [$width, $height] = [$info[0], $info[1]];
        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            throw new MediaRuleViolation('Dimensi gambar tidak valid atau melebihi '.self::MAX_DIMENSION.' piksel.');
        }

        $type = self::ALLOWED_TYPES[$info[2]];
        $storedName = $this->uniqueStoredName($type['ext']);
        $directory = 'media/'.now()->format('Y/m');

        $path = $file->storeAs($directory, $storedName, self::DISK);
        if ($path === false) {
            throw new MediaRuleViolation('File gagal disimpan. Coba lagi.');
        }

        try {
            $media = Media::create([
                'disk' => self::DISK,
                'path' => $path,
                'original_name' => Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 250, ''),
                'stored_name' => $storedName,
                'mime_type' => $type['mime'],
                'size_bytes' => (int) $file->getSize(),
                'checksum' => hash_file('sha256', $realPath),
                'width' => $width,
                'height' => $height,
                'uploaded_by' => $uploader?->getKey(),
            ]);
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }

        $this->activityLogger->log('media.uploaded', $media, ['original_name' => $media->original_name, 'size_bytes' => $media->size_bytes]);

        return $media;
    }

    /**
     * @param  array{alt_text: ?string, caption: ?string}  $data
     */
    public function updateDetails(Media $media, array $data): void
    {
        $media->fill($data);
        $changed = array_keys($media->getDirty());

        if ($changed === []) {
            return;
        }

        $media->save();
        $this->activityLogger->log('media.updated', $media, ['fields' => $changed]);
    }

    /**
     * @return array<string, int> label => number of references (only non-zero entries)
     */
    public function usages(Media $media): array
    {
        $usages = [];

        foreach (self::REFERENCES as [$table, $column, $label]) {
            $count = DB::table($table)->where($column, $media->getKey())->count();
            if ($count > 0) {
                $usages[$label] = $count;
            }
        }

        $homeCards = app(HomeAdvantages::class)->cardsUsingMedia((int) $media->getKey());
        if ($homeCards > 0) {
            $usages['Card Unggulan beranda'] = $homeCards;
        }

        $partnerLogos = app(HomePartners::class)->logosUsingMedia((int) $media->getKey());
        if ($partnerLogos > 0) {
            $usages['Logo Partner beranda'] = $partnerLogos;
        }

        return $usages;
    }

    public function delete(Media $media): void
    {
        $usages = $this->usages($media);
        if ($usages !== []) {
            $list = collect($usages)->map(fn (int $count, string $label): string => "{$label} ({$count})")->join(', ');

            throw new MediaRuleViolation("Media masih dipakai: {$list}. Lepaskan dari konten tersebut terlebih dahulu.");
        }

        DB::transaction(function () use ($media): void {
            $media->delete();
            $this->activityLogger->log('media.deleted', $media, ['original_name' => $media->original_name, 'path' => $media->path]);
        });

        try {
            Storage::disk($media->disk)->delete($media->path);
        } catch (Throwable $exception) {
            Log::warning('Media file could not be deleted; left for orphan pruning.', ['path' => $media->path, 'error' => $exception->getMessage()]);
        }
    }

    private function uniqueStoredName(string $extension): string
    {
        do {
            $name = Str::lower(Str::random(40)).'.'.$extension;
        } while (Media::query()->where('stored_name', $name)->exists());

        return $name;
    }
}
