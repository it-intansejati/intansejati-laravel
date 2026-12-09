<?php

namespace App\Livewire\Admin\ProductCategories;

use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Kategori Produk')]
class Index extends Component
{
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: false)]
    public bool $trashed = false;

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ProductCategory::class);
        $this->notice = session('status');
    }

    /**
     * Top-level categories with their sub-categories, or a flat list while searching / viewing the trash.
     *
     * @return Collection<int, ProductCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        $search = trim($this->search);

        if ($this->trashed || $search !== '') {
            $term = '%'.addcslashes($search, '%_\\').'%';

            return ProductCategory::query()
                ->with('parent:id,name')
                ->withCount('products')
                ->when($this->trashed, fn ($query) => $query->onlyTrashed())
                ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('slug', 'like', $term)))
                ->orderBy('name')
                ->get();
        }

        return ProductCategory::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function isFlatList(): bool
    {
        return $this->trashed || trim($this->search) !== '';
    }

    public function delete(int $categoryId, ActivityLogger $activityLogger): void
    {
        $category = ProductCategory::query()->findOrFail($categoryId);
        $this->authorize('delete', $category);

        $childCount = $category->children()->count();
        if ($childCount > 0) {
            $this->errorMessage = "Kategori \"{$category->name}\" masih memiliki {$childCount} sub-kategori. Pindahkan atau hapus sub-kategori terlebih dahulu.";
            $this->notice = null;

            return;
        }

        $productCount = $category->products()->count();
        $category->delete();
        $activityLogger->log('product_categories.deleted', $category, ['slug' => $category->slug, 'products' => $productCount]);

        $this->notice = "Kategori \"{$category->name}\" dihapus".($productCount > 0 ? "; {$productCount} produk tidak lagi tampil di kategori ini" : '').'. Kategori dapat dipulihkan.';
        $this->errorMessage = null;
        unset($this->categories);
    }

    public function restore(int $categoryId, ActivityLogger $activityLogger): void
    {
        $category = ProductCategory::onlyTrashed()->findOrFail($categoryId);
        $this->authorize('restore', $category);

        if ($category->parent_id !== null && ! ProductCategory::query()->whereKey($category->parent_id)->exists()) {
            $this->errorMessage = "Induk kategori \"{$category->name}\" sedang terhapus. Pulihkan induknya terlebih dahulu.";
            $this->notice = null;

            return;
        }

        $category->restore();
        $activityLogger->log('product_categories.restored', $category);

        $this->notice = "Kategori \"{$category->name}\" dipulihkan sebagai {$category->status->label()}.";
        $this->errorMessage = null;
        unset($this->categories);
    }

    public function render()
    {
        return view('livewire.admin.product-categories.index');
    }
}
