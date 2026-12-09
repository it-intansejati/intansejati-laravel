<?php

namespace App\Livewire\Admin\Seo;

use App\Livewire\Concerns\EditsSeo;
use App\Livewire\Concerns\PicksMedia;
use App\Models\Article;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Product;
use App\Models\SeoMetadata;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * SEO overview across content types, so seo.update holders (e.g. Marketing) can fill metadata
 * without needing the content module's own permissions.
 */
#[Layout('layouts.admin')]
#[Title('SEO')]
class Index extends Component
{
    use EditsSeo, PicksMedia, WithPagination;

    /**
     * Morph alias => [model class, title column, label, public path prefix].
     */
    public const TYPES = [
        'page' => [Page::class, 'title', 'Halaman', '/'],
        'product' => [Product::class, 'name', 'Produk', '/produk/…/'],
        'article' => [Article::class, 'title', 'Artikel', '/berita/'],
        'gallery' => [Gallery::class, 'title', 'Galeri', '/galeri/'],
    ];

    #[Url(except: 'page')]
    public string $type = 'page';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: false)]
    public bool $missingOnly = false;

    #[Locked]
    public ?int $editingId = null;

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', SeoMetadata::class);
        if (! array_key_exists($this->type, self::TYPES)) {
            $this->type = 'page';
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'type' && ! array_key_exists($this->type, self::TYPES)) {
            $this->type = 'page';
        }
        if (in_array($property, ['type', 'search', 'missingOnly'], true)) {
            $this->editingId = null;
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, Model>
     */
    #[Computed]
    public function items(): LengthAwarePaginator
    {
        [$class, $titleColumn] = self::TYPES[$this->type];
        $search = trim($this->search);

        return $class::query()
            ->with('seo')
            ->when($search !== '', function (Builder $query) use ($search, $titleColumn): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $inner) => $inner->where($titleColumn, 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->when($this->missingOnly, fn (Builder $query) => $query->whereDoesntHave(
                'seo',
                fn (Builder $seo) => $seo->whereNotNull('meta_title')->whereNotNull('meta_description'),
            ))
            ->orderBy($titleColumn)
            ->paginate(20);
    }

    #[Computed]
    public function editingTitle(): ?string
    {
        $model = $this->editingModel();

        return $model?->getAttribute(self::TYPES[$this->type][1]);
    }

    public function edit(int $id): void
    {
        $this->authorize('update', new SeoMetadata);

        $model = $this->findModel($id);
        $this->resetSeoFields();
        $this->editingId = $model->getKey();
        $this->loadSeo($model);
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetSeoFields();
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $this->authorize('update', new SeoMetadata);
        $model = $this->editingModel();
        abort_if($model === null, 404);

        $this->validate($this->seoRules(), [
            'seo_canonical_url.url' => 'Canonical harus alamat http(s) lengkap.',
        ]);
        $this->saveSeo($model, $activityLogger);

        $this->notice = 'SEO "'.$model->getAttribute(self::TYPES[$this->type][1]).'" disimpan.';
        $this->editingId = null;
        $this->resetSeoFields();
        unset($this->items);
    }

    public function render()
    {
        return view('livewire.admin.seo.index', ['types' => self::TYPES]);
    }

    /**
     * @return list<string>
     */
    protected function pickableMediaProperties(): array
    {
        return $this->seoEditable() && $this->editingId !== null ? ['seo_og_image_id'] : [];
    }

    private function editingModel(): ?Model
    {
        return $this->editingId === null ? null : $this->findModel($this->editingId);
    }

    private function findModel(int $id): Model
    {
        $class = self::TYPES[$this->type][0];

        return $class::query()->findOrFail($id);
    }

    private function resetSeoFields(): void
    {
        $this->reset('seo_meta_title', 'seo_meta_description', 'seo_canonical_url', 'seo_robots', 'seo_og_title', 'seo_og_description', 'seo_og_image_id');
        $this->resetValidation();
    }
}
