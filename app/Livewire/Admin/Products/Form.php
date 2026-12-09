<?php

namespace App\Livewire\Admin\Products;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\EditsSeo;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Form extends Component
{
    use EditsSeo;
    use PicksMedia {
        pickMedia as assignPickedMedia;
    }

    public const MAX_IMAGES = 30;

    public const MAX_SPECIFICATIONS = 50;

    /** Pseudo-property used by the media picker to append an image to the gallery. */
    private const GALLERY_PICKER = 'gallery';

    #[Locked]
    public ?int $productId = null;

    #[Locked]
    public string $originalStatus = 'draft';

    #[Locked]
    public bool $originalFeatured = false;

    public string $name = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $sku = '';

    public string $excerpt = '';

    public string $description = '';

    public string $status = 'draft';

    /** Local business time (Asia/Jakarta) in Y-m-d\TH:i, converted to UTC on save. */
    public string $published_at = '';

    public bool $is_featured = false;

    public ?int $featured_media_id = null;

    /** @var list<int> */
    public array $categoryIds = [];

    /** @var list<array{media_id: int, caption: string, alt_text: string, is_featured: bool}> */
    public array $images = [];

    /** @var list<array{label: string, value: string, unit: string}> */
    public array $specifications = [];

    public function mount(?Product $product = null): void
    {
        if ($product === null || ! $product->exists) {
            $this->authorize('create', Product::class);

            return;
        }

        $this->authorize('update', $product);

        $this->productId = $product->id;
        $this->name = $product->name;
        $this->slug = $product->slug;
        $this->slugEdited = true;
        $this->sku = (string) $product->sku;
        $this->excerpt = (string) $product->excerpt;
        $this->description = (string) $product->description;
        $this->status = $product->status->value;
        $this->originalStatus = $product->status->value;
        $this->published_at = $product->published_at?->timezone(config('app.business_timezone'))->format('Y-m-d\TH:i') ?? '';
        $this->is_featured = $product->is_featured;
        $this->originalFeatured = $product->is_featured;
        $this->featured_media_id = $product->featured_media_id;
        $this->categoryIds = $product->categories()->pluck('product_categories.id')->map(fn ($id): int => (int) $id)->all();
        $this->images = $this->imageRowsOf($product);
        $this->specifications = $this->specificationRowsOf($product);

        $this->loadSeo($product);
    }

    public function updatedName(string $value): void
    {
        if (! $this->slugEdited) {
            $this->slug = ContentSlug::make($value);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugEdited = true;
    }

    #[Computed]
    public function canPublish(): bool
    {
        return (bool) Auth::user()?->can('publish', Product::class);
    }

    #[Computed]
    public function canFeature(): bool
    {
        return (bool) Auth::user()?->can('feature', Product::class);
    }

    #[Computed]
    public function featuredMedia(): ?Media
    {
        return $this->featured_media_id === null ? null : Media::query()->find($this->featured_media_id);
    }

    /**
     * Active categories grouped as top level followed by their sub-categories.
     *
     * @return Collection<int, ProductCategory>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        return ProductCategory::query()
            ->whereNull('parent_id')
            ->with('children:id,parent_id,name,status')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    /**
     * @return Collection<int, Media>
     */
    #[Computed]
    public function galleryMedia(): Collection
    {
        return Media::query()->whereKey(array_column($this->images, 'media_id'))->get()->keyBy('id');
    }

    public function pickMedia(int $mediaId): void
    {
        if ($this->pickingMediaFor !== self::GALLERY_PICKER) {
            $this->assignPickedMedia($mediaId);

            return;
        }

        $this->pickingMediaFor = null;
        $mediaId = Media::query()->whereKey($mediaId)->value('id');

        if ($mediaId === null || in_array($mediaId, array_column($this->images, 'media_id'), true)) {
            return;
        }
        if (count($this->images) >= self::MAX_IMAGES) {
            $this->addError('images', 'Maksimal '.self::MAX_IMAGES.' gambar per produk.');

            return;
        }

        $this->images[] = ['media_id' => $mediaId, 'caption' => '', 'alt_text' => '', 'is_featured' => false];
        unset($this->galleryMedia);
    }

    public function moveImage(int $index, string $direction): void
    {
        $this->images = $this->moved($this->images, $index, $direction);
    }

    public function removeImage(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
        unset($this->galleryMedia);
    }

    /**
     * At most one gallery image is featured; choosing the current one again clears it.
     */
    public function featureImage(int $index): void
    {
        if (! isset($this->images[$index])) {
            return;
        }

        $makeFeatured = ! $this->images[$index]['is_featured'];
        foreach ($this->images as $position => $image) {
            $this->images[$position]['is_featured'] = $makeFeatured && $position === $index;
        }
    }

    public function addSpecification(): void
    {
        if (count($this->specifications) >= self::MAX_SPECIFICATIONS) {
            $this->addError('specifications', 'Maksimal '.self::MAX_SPECIFICATIONS.' baris spesifikasi.');

            return;
        }

        $this->specifications[] = ['label' => '', 'value' => '', 'unit' => ''];
    }

    public function moveSpecification(int $index, string $direction): void
    {
        $this->specifications = $this->moved($this->specifications, $index, $direction);
    }

    public function removeSpecification(int $index): void
    {
        unset($this->specifications[$index]);
        $this->specifications = array_values($this->specifications);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $product = $this->productId === null ? null : Product::query()->findOrFail($this->productId);
        $product === null ? $this->authorize('create', Product::class) : $this->authorize('update', $product);

        $statusChanges = $product === null ? $this->status !== PublicationStatus::Draft->value : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', Product::class);
        }
        if ($this->is_featured !== $this->originalFeatured) {
            $this->authorize('feature', Product::class);
        }

        $this->slug = trim($this->slug);
        $this->sku = trim($this->sku);
        $this->images = array_values($this->images);
        $this->specifications = array_values($this->specifications);

        $validated = $this->validate(
            [
                'name' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('products', $this->productId),
                'sku' => ['nullable', 'string', 'max:191', Rule::unique('products', 'sku')->ignore($this->productId)],
                'excerpt' => ['nullable', 'string', 'max:500'],
                'description' => ['nullable', 'string', 'max:500000'],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'published_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
                'is_featured' => ['boolean'],
                'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
                'categoryIds' => ['array', 'max:50'],
                'categoryIds.*' => ['integer', 'distinct', Rule::exists('product_categories', 'id')->whereNull('deleted_at')],
                'images' => ['array', 'max:'.self::MAX_IMAGES],
                'images.*.media_id' => ['required', 'integer', 'distinct', Rule::exists('media', 'id')],
                'images.*.caption' => ['nullable', 'string', 'max:500'],
                'images.*.alt_text' => ['nullable', 'string', 'max:255'],
                'images.*.is_featured' => ['boolean'],
                'specifications' => ['array', 'max:'.self::MAX_SPECIFICATIONS],
                'specifications.*.label' => ['required', 'string', 'max:191'],
                'specifications.*.value' => ['required', 'string', 'max:5000'],
                'specifications.*.unit' => ['nullable', 'string', 'max:50'],
                ...$this->seoRules(),
            ],
            [
                'name.required' => 'Nama produk wajib diisi.',
                'sku.unique' => 'SKU sudah dipakai produk lain, termasuk produk yang dihapus.',
                'categoryIds.*.exists' => 'Kategori yang dipilih tidak tersedia.',
                'images.*.media_id.exists' => 'Gambar tidak lagi tersedia di Media Library.',
                'images.*.media_id.distinct' => 'Gambar yang sama tidak boleh dipakai dua kali.',
                'specifications.*.label.required' => 'Label spesifikasi wajib diisi.',
                'specifications.*.value.required' => 'Nilai spesifikasi wajib diisi.',
                ...ContentSlug::messages(),
            ],
        );

        if (count(array_filter(array_column($validated['images'], 'is_featured'))) > 1) {
            throw ValidationException::withMessages(['images' => 'Hanya satu gambar galeri yang dapat ditandai unggulan.']);
        }

        $status = PublicationStatus::from($validated['status']);
        $publishedAt = $validated['published_at']
            ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['published_at'], config('app.business_timezone'))->utc()
            : null;
        if ($status === PublicationStatus::Published && $publishedAt === null) {
            $publishedAt = now();
        }

        $attributes = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'sku' => $validated['sku'] ?: null,
            'excerpt' => trim((string) $validated['excerpt']) ?: null,
            'description' => HtmlSanitizer::clean($validated['description']),
            'status' => $status,
            'published_at' => $publishedAt,
            'is_featured' => (bool) $validated['is_featured'],
            'featured_media_id' => $validated['featured_media_id'],
            'updated_by' => Auth::id(),
        ];

        $images = $this->normalisedImages($validated['images']);
        $specifications = $this->normalisedSpecifications($validated['specifications']);
        $categoryIds = array_map('intval', $validated['categoryIds']);

        DB::transaction(function () use ($product, $attributes, $images, $specifications, $categoryIds, $activityLogger): void {
            if ($product === null) {
                $product = Product::create([...$attributes, 'created_by' => Auth::id()]);
                $this->syncCategories($product, $categoryIds);
                $this->syncImages($product, $images);
                $this->syncSpecifications($product, $specifications);
                $activityLogger->log('products.created', $product, [
                    'status' => $product->status->value,
                    'categories' => count($categoryIds),
                    'images' => count($images),
                    'specifications' => count($specifications),
                ]);
            } else {
                $product->fill($attributes);
                $changed = array_values(array_diff(array_keys($product->getDirty()), ['updated_by', 'updated_at']));
                $product->save();

                if ($this->syncCategories($product, $categoryIds)) {
                    $changed[] = 'categories';
                }
                if ($this->syncImages($product, $images)) {
                    $changed[] = 'images';
                }
                if ($this->syncSpecifications($product, $specifications)) {
                    $changed[] = 'specifications';
                }

                if ($changed !== []) {
                    $activityLogger->log('products.updated', $product, ['fields' => $changed]);
                }
                if ($this->originalStatus !== $product->status->value) {
                    $activityLogger->log('products.status_changed', $product, ['from' => $this->originalStatus, 'to' => $product->status->value]);
                }
            }

            if ($this->originalFeatured !== $product->is_featured) {
                $activityLogger->log('products.featured_changed', $product, ['from' => $this->originalFeatured, 'to' => $product->is_featured]);
            }

            $this->saveSeo($product, $activityLogger);
        });

        session()->flash('status', 'Produk disimpan.');
        $this->redirectRoute('admin.products.index');
    }

    public function render()
    {
        return view('livewire.admin.products.form', [
            'statusOptions' => PublicationStatus::options(),
        ])->title($this->productId === null ? 'Tambah Produk' : 'Ubah Produk');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        $properties = ['featured_media_id', self::GALLERY_PICKER];

        return $this->seoEditable() ? [...$properties, 'seo_og_image_id'] : $properties;
    }

    /**
     * Keeps links to soft-deleted categories (they are not selectable but may be restored later).
     *
     * @param  list<int>  $categoryIds
     */
    private function syncCategories(Product $product, array $categoryIds): bool
    {
        $trashedLinks = ProductCategory::onlyTrashed()
            ->whereIn('id', $product->categories()->withTrashed()->pluck('product_categories.id'))
            ->pluck('id')
            ->all();

        $changes = $product->categories()->sync(array_values(array_unique([...$categoryIds, ...$trashedLinks])));

        return $changes['attached'] !== [] || $changes['detached'] !== [];
    }

    /**
     * Rows are matched on media_id (unique per product), so ids sent by the browser are never trusted.
     *
     * @param  list<array{media_id: int, caption: ?string, alt_text: ?string, sort_order: int, is_featured: bool}>  $images
     */
    private function syncImages(Product $product, array $images): bool
    {
        if ($this->imageRowsOf($product) === $this->formRowsFromImages($images)) {
            return false;
        }

        $product->images()->whereNotIn('media_id', array_column($images, 'media_id'))->delete();
        foreach ($images as $image) {
            $product->images()->updateOrCreate(['media_id' => $image['media_id']], $image);
        }

        return true;
    }

    /**
     * @param  list<array{label: string, value: string, unit: ?string, sort_order: int}>  $specifications
     */
    private function syncSpecifications(Product $product, array $specifications): bool
    {
        $current = $product->specifications()->get()
            ->map(fn ($row): array => ['label' => $row->label, 'value' => $row->value, 'unit' => $row->unit, 'sort_order' => $row->sort_order])
            ->all();

        if ($current === $specifications) {
            return false;
        }

        $product->specifications()->delete();
        $product->specifications()->createMany($specifications);

        return true;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{media_id: int, caption: ?string, alt_text: ?string, sort_order: int, is_featured: bool}>
     */
    private function normalisedImages(array $rows): array
    {
        return array_map(fn (array $row, int $position): array => [
            'media_id' => (int) $row['media_id'],
            'caption' => trim((string) ($row['caption'] ?? '')) ?: null,
            'alt_text' => trim((string) ($row['alt_text'] ?? '')) ?: null,
            'sort_order' => $position,
            'is_featured' => (bool) ($row['is_featured'] ?? false),
        ], $rows, array_keys($rows));
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{label: string, value: string, unit: ?string, sort_order: int}>
     */
    private function normalisedSpecifications(array $rows): array
    {
        return array_map(fn (array $row, int $position): array => [
            'label' => trim((string) $row['label']),
            'value' => trim((string) $row['value']),
            'unit' => trim((string) ($row['unit'] ?? '')) ?: null,
            'sort_order' => $position,
        ], $rows, array_keys($rows));
    }

    /**
     * @return list<array{media_id: int, caption: string, alt_text: string, is_featured: bool}>
     */
    private function imageRowsOf(Product $product): array
    {
        return $product->images()->get()
            ->map(fn ($image): array => [
                'media_id' => (int) $image->media_id,
                'caption' => (string) $image->caption,
                'alt_text' => (string) $image->alt_text,
                'is_featured' => (bool) $image->is_featured,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<array{media_id: int, caption: ?string, alt_text: ?string, sort_order: int, is_featured: bool}>  $images
     * @return list<array{media_id: int, caption: string, alt_text: string, is_featured: bool}>
     */
    private function formRowsFromImages(array $images): array
    {
        return array_map(fn (array $image): array => [
            'media_id' => $image['media_id'],
            'caption' => (string) $image['caption'],
            'alt_text' => (string) $image['alt_text'],
            'is_featured' => $image['is_featured'],
        ], $images);
    }

    /**
     * @return list<array{label: string, value: string, unit: string}>
     */
    private function specificationRowsOf(Product $product): array
    {
        return $product->specifications()->get()
            ->map(fn ($row): array => ['label' => $row->label, 'value' => $row->value, 'unit' => (string) $row->unit])
            ->values()
            ->all();
    }

    /**
     * @template TRow
     *
     * @param  list<TRow>  $rows
     * @return list<TRow>
     */
    private function moved(array $rows, int $index, string $direction): array
    {
        $rows = array_values($rows);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (! isset($rows[$index], $rows[$target])) {
            return $rows;
        }

        [$rows[$index], $rows[$target]] = [$rows[$target], $rows[$index]];

        return $rows;
    }
}
