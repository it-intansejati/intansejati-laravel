<?php

namespace App\Livewire\Admin\Pages;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Services\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Halaman')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** draft | published | archived | trashed | '' */
    #[Url(except: '')]
    public string $status = '';

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Page::class);
        $this->notice = session('status');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, Page>
     */
    #[Computed]
    public function pages(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return Page::query()
            ->with('updater:id,name')
            ->when($this->status === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when(PublicationStatus::tryFrom($this->status) !== null, fn ($query) => $query->where('status', $this->status))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('title', 'like', $term)->orWhere('slug', 'like', $term));
            })
            ->latest('updated_at')
            ->paginate(15);
    }

    public function delete(int $pageId, ActivityLogger $activityLogger): void
    {
        $page = Page::query()->findOrFail($pageId);
        $this->authorize('delete', $page);

        $page->delete();
        $activityLogger->log('pages.deleted', $page, ['slug' => $page->slug]);

        $this->notice = "Halaman \"{$page->title}\" dihapus. Slug tetap dicadangkan; halaman dapat dipulihkan.";
        $this->errorMessage = null;
        unset($this->pages);
    }

    public function restore(int $pageId, ActivityLogger $activityLogger): void
    {
        $page = Page::onlyTrashed()->findOrFail($pageId);
        $this->authorize('restore', $page);

        if (Page::query()->where('slug', $page->slug)->whereKeyNot($page->id)->exists()) {
            $this->errorMessage = "Slug \"{$page->slug}\" sudah dipakai halaman lain. Ubah slug halaman tersebut sebelum memulihkan.";

            return;
        }

        $page->restore();
        $activityLogger->log('pages.restored', $page);

        $this->notice = "Halaman \"{$page->title}\" dipulihkan sebagai {$page->status->label()}.";
        $this->errorMessage = null;
        unset($this->pages);
    }

    public function render()
    {
        return view('livewire.admin.pages.index');
    }
}
