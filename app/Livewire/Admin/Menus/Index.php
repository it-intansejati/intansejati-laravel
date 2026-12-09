<?php

namespace App\Livewire\Admin\Menus;

use App\Models\Menu;
use App\Services\ActivityLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Menu')]
class Index extends Component
{
    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Menu::class);
        $this->notice = session('status');
    }

    /**
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function menus(): Collection
    {
        return Menu::query()->withCount('items')->orderBy('name')->get();
    }

    public function delete(int $menuId, ActivityLogger $activityLogger): void
    {
        $menu = Menu::query()->findOrFail($menuId);
        $this->authorize('delete', $menu);

        DB::transaction(function () use ($menu, $activityLogger): void {
            $itemCount = $menu->items()->count();
            $menu->delete();
            $activityLogger->log('menus.deleted', $menu, ['slug' => $menu->slug, 'items_deleted' => $itemCount]);
        });

        $this->notice = "Menu \"{$menu->name}\" beserta itemnya dihapus.";
        unset($this->menus);
    }

    public function render()
    {
        return view('livewire.admin.menus.index');
    }
}
