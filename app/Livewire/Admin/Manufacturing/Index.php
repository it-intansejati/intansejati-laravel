<?php

namespace App\Livewire\Admin\Manufacturing;

use App\Models\ManufacturingSection;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Manufaktur')]
class Index extends Component
{
    #[Url(except: false)]
    public bool $trashed = false;

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', ManufacturingSection::class);
        $this->notice = session('status');
    }

    /**
     * @return Collection<int, ManufacturingSection>
     */
    #[Computed]
    public function sections(): Collection
    {
        return ManufacturingSection::query()
            ->withCount('items')
            ->when($this->trashed, fn ($query) => $query->onlyTrashed())
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    public function delete(int $sectionId, ActivityLogger $activityLogger): void
    {
        $section = ManufacturingSection::query()->findOrFail($sectionId);
        $this->authorize('delete', $section);

        $itemCount = $section->items()->count();
        if ($itemCount > 0) {
            $this->errorMessage = "Section \"{$section->title}\" masih memiliki {$itemCount} item. Pindahkan atau hapus item terlebih dahulu.";
            $this->notice = null;

            return;
        }

        $section->delete();
        $activityLogger->log('manufacturing_sections.deleted', $section, ['slug' => $section->slug]);

        $this->notice = "Section \"{$section->title}\" dihapus. Slug tetap dicadangkan; section dapat dipulihkan.";
        $this->errorMessage = null;
        unset($this->sections);
    }

    public function restore(int $sectionId, ActivityLogger $activityLogger): void
    {
        $section = ManufacturingSection::onlyTrashed()->findOrFail($sectionId);
        $this->authorize('restore', $section);

        $section->restore();
        $activityLogger->log('manufacturing_sections.restored', $section);

        $this->notice = "Section \"{$section->title}\" dipulihkan sebagai {$section->status->label()}.";
        $this->errorMessage = null;
        unset($this->sections);
    }

    public function render()
    {
        return view('livewire.admin.manufacturing.index');
    }
}
