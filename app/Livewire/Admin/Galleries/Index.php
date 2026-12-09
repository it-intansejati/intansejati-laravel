<?php

namespace App\Livewire\Admin\Galleries;

use App\Enums\PublicationStatus;
use App\Models\Gallery;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Galeri')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** draft | published | archived | trashed | '' */
    #[Url(except: '')]
    public string $status = '';

    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Gallery::class);
        $this->notice = session('status');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, Gallery>
     */
    #[Computed]
    public function galleries(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Gallery::query()
            ->with('coverMedia')
            ->withCount('items')
            ->when($this->status === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when(PublicationStatus::tryFrom($this->status) !== null, fn ($query) => $query->where('status', $this->status))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->paginate(15);
    }

    public function delete(int $galleryId, ActivityLogger $activityLogger): void
    {
        $gallery = Gallery::query()->findOrFail($galleryId);
        $this->authorize('delete', $gallery);

        $gallery->delete();
        $activityLogger->log('galleries.deleted', $gallery, ['slug' => $gallery->slug]);

        $this->notice = "Galeri \"{$gallery->title}\" dihapus. Slug tetap dicadangkan; galeri dapat dipulihkan.";
        unset($this->galleries);
    }

    public function restore(int $galleryId, ActivityLogger $activityLogger): void
    {
        $gallery = Gallery::onlyTrashed()->findOrFail($galleryId);
        $this->authorize('restore', $gallery);

        $gallery->restore();
        $activityLogger->log('galleries.restored', $gallery);

        $this->notice = "Galeri \"{$gallery->title}\" dipulihkan sebagai {$gallery->status->label()}.";
        unset($this->galleries);
    }

    public function render()
    {
        return view('livewire.admin.galleries.index');
    }
}
