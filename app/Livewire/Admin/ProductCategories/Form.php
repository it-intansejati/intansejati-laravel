<?php

namespace App\Livewire\Admin\ProductCategories;

use App\Enums\PublicationStatus;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Media;
use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Form extends Component
{
    use PicksMedia;

    #[Locked]
    public ?int $categoryId = null;

    public string $name = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public ?int $parent_id = null;

    public string $description = '';

    public string $status = 'draft';

    public int $sort_order = 0;

    public ?int $featured_media_id = null;

    public function mount(?ProductCategory $category = null): void
    {
        if ($category === null || ! $category->exists) {
            $this->authorize('create', ProductCategory::class);

            return;
        }

        $this->authorize('update', $category);

        $this->categoryId = $category->id;
        $this->name = $category->name;
        $this->slug = $category->slug;
        $this->slugEdited = true;
        $this->parent_id = $category->parent_id;
        $this->description = (string) $category->description;
        $this->status = $category->status->value;
        $this->sort_order = $category->sort_order;
        $this->featured_media_id = $category->featured_media_id;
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

    /**
     * Only active top-level categories can be parents (maximum depth of two levels).
     *
     * @return Collection<int, ProductCategory>
     */
    #[Computed]
    public function parentOptions(): Collection
    {
        return ProductCategory::query()
            ->whereNull('parent_id')
            ->when($this->categoryId !== null, fn ($query) => $query->whereKeyNot($this->categoryId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * A category with sub-categories (including deleted ones that may be restored) must stay at the top level.
     */
    #[Computed]
    public function hasChildren(): bool
    {
        return $this->categoryId !== null
            && ProductCategory::withTrashed()->where('parent_id', $this->categoryId)->exists();
    }

    #[Computed]
    public function featuredMedia(): ?Media
    {
        return $this->featured_media_id === null ? null : Media::query()->find($this->featured_media_id);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $category = $this->categoryId === null ? null : ProductCategory::query()->findOrFail($this->categoryId);
        $category === null ? $this->authorize('create', ProductCategory::class) : $this->authorize('update', $category);

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'name' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('product_categories', $this->categoryId),
                'parent_id' => array_values(array_filter([
                    'nullable',
                    'integer',
                    $this->hasChildren ? 'prohibited' : null,
                    Rule::exists('product_categories', 'id')->whereNull('parent_id')->whereNull('deleted_at'),
                    $this->categoryId !== null ? Rule::notIn([$this->categoryId]) : null,
                ])),
                'description' => ['nullable', 'string', 'max:2000'],
                'status' => ['required', Rule::enum(PublicationStatus::class)],
                'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
                'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            ],
            [
                'name.required' => 'Nama kategori wajib diisi.',
                'parent_id.prohibited' => 'Kategori ini memiliki sub-kategori sehingga harus tetap di level atas.',
                'parent_id.exists' => 'Induk harus kategori level atas yang belum dihapus.',
                'parent_id.not_in' => 'Kategori tidak dapat menjadi induk dirinya sendiri.',
                ...ContentSlug::messages(),
            ],
        );

        $attributes = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'parent_id' => $validated['parent_id'],
            'description' => trim((string) $validated['description']) ?: null,
            'status' => PublicationStatus::from($validated['status']),
            'sort_order' => $validated['sort_order'],
            'featured_media_id' => $validated['featured_media_id'],
        ];

        if ($category === null) {
            $category = ProductCategory::create($attributes);
            $activityLogger->log('product_categories.created', $category, ['status' => $category->status->value]);
        } else {
            $originalStatus = $category->status->value;
            $category->fill($attributes);
            $changed = array_values(array_diff(array_keys($category->getDirty()), ['updated_at']));
            $category->save();

            if ($changed !== []) {
                $activityLogger->log('product_categories.updated', $category, ['fields' => $changed]);
            }
            if ($originalStatus !== $category->status->value) {
                $activityLogger->log('product_categories.status_changed', $category, ['from' => $originalStatus, 'to' => $category->status->value]);
            }
        }

        session()->flash('status', 'Kategori disimpan.');
        $this->redirectRoute('admin.product-categories.index');
    }

    public function render()
    {
        return view('livewire.admin.product-categories.form', [
            'statusOptions' => PublicationStatus::options(),
        ])->title($this->categoryId === null ? 'Tambah Kategori Produk' : 'Ubah Kategori Produk');
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return ['featured_media_id'];
    }
}
