<?php

namespace App\Livewire\Admin\Products;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Produk')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** draft | published | archived | trashed | '' */
    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: false)]
    public bool $featuredOnly = false;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Product::class);
        $this->notice = session('status');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'category', 'featuredOnly'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return Collection<int, ProductCategory>
     */
    #[Computed]
    public function categoryOptions(): Collection
    {
        return ProductCategory::query()->orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Product::query()
            ->with(['categories:id,name', 'updater:id,name'])
            ->when($this->status === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when(PublicationStatus::tryFrom($this->status) !== null, fn ($query) => $query->where('status', $this->status))
            ->when(ctype_digit($this->category), fn ($query) => $query->whereHas('categories', fn ($inner) => $inner->whereKey((int) $this->category)))
            ->when($this->featuredOnly, fn ($query) => $query->where('is_featured', true))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('slug', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->latest('updated_at')
            ->paginate(15);
    }

    public function delete(int $productId, ActivityLogger $activityLogger): void
    {
        $product = Product::query()->findOrFail($productId);
        $this->authorize('delete', $product);

        $product->delete();
        $activityLogger->log('products.deleted', $product, ['slug' => $product->slug, 'sku' => $product->sku]);

        $this->notice = "Produk \"{$product->name}\" dihapus. Slug dan SKU tetap dicadangkan; produk dapat dipulihkan.";
        unset($this->products);
    }

    public function restore(int $productId, ActivityLogger $activityLogger): void
    {
        $product = Product::onlyTrashed()->findOrFail($productId);
        $this->authorize('restore', $product);

        $product->restore();
        $activityLogger->log('products.restored', $product);

        $this->notice = "Produk \"{$product->name}\" dipulihkan sebagai {$product->status->label()}.";
        unset($this->products);
    }

    public function render()
    {
        return view('livewire.admin.products.index');
    }
}
