<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Public media library. No soft delete (spec 23 §4.23); RFQ attachments never live here.
 */
#[Table('media')]
#[Fillable(['disk', 'path', 'original_name', 'stored_name', 'mime_type', 'size_bytes', 'checksum', 'alt_text', 'caption', 'width', 'height', 'uploaded_by'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /**
     * Files on the local "public" disk are served from /storage on the host the visitor is using
     * (localhost, 127.0.0.1, a LAN IP or the real domain), so images stay same-origin for the CSP
     * whatever APP_URL says. Outside a request, asset() falls back to APP_URL. Other disks keep their own URL.
     */
    public function publicUrl(): string
    {
        if ($this->disk === 'public' && config('filesystems.disks.public.driver') === 'local') {
            return asset('storage/'.ltrim($this->path, '/'));
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function productImages(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    /**
     * @return HasMany<GalleryItem, $this>
     */
    public function galleryItems(): HasMany
    {
        return $this->hasMany(GalleryItem::class);
    }

    /**
     * @return BelongsToMany<ManufacturingItem, $this>
     */
    public function manufacturingItems(): BelongsToMany
    {
        return $this->belongsToMany(ManufacturingItem::class, 'manufacturing_item_media')
            ->withPivot(['caption', 'sort_order'])
            ->withTimestamps();
    }
}
