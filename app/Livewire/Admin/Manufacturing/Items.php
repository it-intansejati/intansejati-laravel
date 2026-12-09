<?php

namespace App\Livewire\Admin\Manufacturing;

use App\Models\ManufacturingItem;
use App\Models\ManufacturingSection;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Items extends Component
{
    #[Locked]
    public ManufacturingSection $section;

    #[Url(except: false)]
    public bool $trashed = false;

    public ?string $notice = null;

    public function mount(ManufacturingSection $section): void
    {
        $this->authorize('viewAny', ManufacturingItem::class);

        $this->section = $section;
        $this->notice = session('status');
    }

    /**
     * @return Collection<int, ManufacturingItem>
     */
    #[Computed]
    public function items(): Collection
    {
        return ManufacturingItem::query()
            ->where('section_id', $this->section->id)
            ->withCount('media')
            ->when($this->trashed, fn ($query) => $query->onlyTrashed())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function delete(int $itemId, ActivityLogger $activityLogger): void
    {
        $item = $this->findItem($itemId);
        $this->authorize('delete', $item);

        $item->delete();
        $activityLogger->log('manufacturing_items.deleted', $item, ['slug' => $item->slug]);

        $this->notice = "Item \"{$item->title}\" dihapus. Slug tetap dicadangkan; item dapat dipulihkan.";
        unset($this->items);
    }

    public function restore(int $itemId, ActivityLogger $activityLogger): void
    {
        $item = $this->findItem($itemId, onlyTrashed: true);
        $this->authorize('restore', $item);

        $item->restore();
        $activityLogger->log('manufacturing_items.restored', $item);

        $this->notice = "Item \"{$item->title}\" dipulihkan sebagai {$item->status->label()}.";
        unset($this->items);
    }

    public function render()
    {
        return view('livewire.admin.manufacturing.items')->title('Item: '.$this->section->title);
    }

    /**
     * Items are always looked up inside the current section, so ids of other sections give 404.
     */
    private function findItem(int $itemId, bool $onlyTrashed = false): ManufacturingItem
    {
        return ManufacturingItem::query()
            ->when($onlyTrashed, fn ($query) => $query->onlyTrashed())
            ->where('section_id', $this->section->id)
            ->findOrFail($itemId);
    }
}
