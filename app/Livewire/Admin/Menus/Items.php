<?php

namespace App\Livewire\Admin\Menus;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Rules\SafeLinkUrl;
use App\Services\ActivityLogger;
use App\Support\PublicRoutes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Manage the items of one menu: two levels, one target per item, manual ordering.
 */
#[Layout('layouts.admin')]
class Items extends Component
{
    #[Locked]
    public int $menuId;

    /** null = form closed, 0 = new item, >0 = editing that item */
    public ?int $editingId = null;

    public string $label = '';

    public string $linkType = MenuItem::TYPE_PAGE;

    public ?int $page_id = null;

    public string $route_name = '';

    public string $url = '';

    public string $target = '_self';

    public ?int $parent_id = null;

    public bool $is_active = true;

    public ?string $notice = null;

    public function mount(Menu $menu): void
    {
        $this->authorize('view', $menu);
        $this->menuId = $menu->id;
        $this->notice = session('status');
    }

    #[Computed]
    public function menu(): Menu
    {
        return Menu::query()->findOrFail($this->menuId);
    }

    #[Computed]
    public function canEdit(): bool
    {
        return auth()->user()->can('update', $this->menu);
    }

    /**
     * @return Collection<int, MenuItem>
     */
    #[Computed]
    public function tree(): Collection
    {
        return $this->menu->rootItems()->with(['children.page:id,title,slug', 'page:id,title,slug'])->get();
    }

    /**
     * Top-level items that may become a parent (never the item itself; items with children stay top-level).
     *
     * @return Collection<int, MenuItem>
     */
    #[Computed]
    public function parentOptions(): Collection
    {
        return $this->menu->rootItems()->when($this->editingId, fn ($query) => $query->whereKeyNot($this->editingId))->get(['id', 'label']);
    }

    /**
     * @return Collection<int, Page>
     */
    #[Computed]
    public function pageOptions(): Collection
    {
        return Page::query()->orderBy('title')->get(['id', 'title', 'slug', 'status']);
    }

    public function create(): void
    {
        $this->authorize('update', $this->menu);
        $this->resetForm();
        $this->editingId = 0;
    }

    public function edit(int $itemId): void
    {
        $this->authorize('update', $this->menu);
        $item = $this->findItem($itemId);

        $this->resetValidation();
        $this->editingId = $item->id;
        $this->label = $item->label;
        $this->linkType = $item->linkType();
        $this->page_id = $item->page_id;
        $this->route_name = (string) $item->route_name;
        $this->url = (string) $item->url;
        $this->target = $item->target;
        $this->parent_id = $item->parent_id;
        $this->is_active = $item->is_active;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $menu = $this->menu;
        $this->authorize('update', $menu);

        $validated = $this->validate(
            [
                'label' => ['required', 'string', 'max:191'],
                'linkType' => ['required', Rule::in([MenuItem::TYPE_PAGE, MenuItem::TYPE_ROUTE, MenuItem::TYPE_URL])],
                'page_id' => [Rule::requiredIf($this->linkType === MenuItem::TYPE_PAGE), 'nullable', 'integer', Rule::exists('pages', 'id')->whereNull('deleted_at')],
                'route_name' => [Rule::requiredIf($this->linkType === MenuItem::TYPE_ROUTE), 'nullable', Rule::in(array_keys(PublicRoutes::MENU_TARGETS))],
                'url' => [Rule::requiredIf($this->linkType === MenuItem::TYPE_URL), 'nullable', 'string', 'max:2048', ...($this->linkType === MenuItem::TYPE_URL ? [new SafeLinkUrl] : [])],
                'target' => ['required', Rule::in(array_keys(MenuItem::TARGETS))],
                'parent_id' => ['nullable', 'integer', Rule::exists('menu_items', 'id')->where('menu_id', $menu->id)->whereNull('parent_id')],
                'is_active' => ['boolean'],
            ],
            [
                'label.required' => 'Label wajib diisi.',
                'page_id.required' => 'Pilih halaman tujuan.',
                'route_name.required' => 'Pilih halaman sistem tujuan.',
                'url.required' => 'Isi alamat tautan.',
                'parent_id.exists' => 'Induk harus item level atas pada menu yang sama.',
            ],
        );

        $item = $this->editingId ? $this->findItem($this->editingId) : null;

        if ($item !== null && $validated['parent_id'] !== null && $item->children()->exists()) {
            $this->addError('parent_id', 'Item yang memiliki sub-item tidak dapat dijadikan sub-item (maksimal 2 level).');

            return;
        }

        $attributes = [
            'label' => trim($validated['label']),
            'page_id' => $this->linkType === MenuItem::TYPE_PAGE ? $validated['page_id'] : null,
            'route_name' => $this->linkType === MenuItem::TYPE_ROUTE ? $validated['route_name'] : null,
            'url' => $this->linkType === MenuItem::TYPE_URL ? trim((string) $validated['url']) : null,
            'target' => $validated['target'],
            'parent_id' => $validated['parent_id'],
            'is_active' => $validated['is_active'],
        ];

        if ($item === null) {
            $nextOrder = (int) $menu->items()->where('parent_id', $attributes['parent_id'])->max('sort_order') + 1;
            $item = $menu->items()->create([...$attributes, 'sort_order' => $nextOrder]);
            $activityLogger->log('menu_items.created', $item, ['menu_id' => $menu->id, 'type' => $item->linkType()]);
            $this->notice = "Item \"{$item->label}\" ditambahkan.";
        } else {
            $item->fill($attributes);
            $changed = array_values(array_diff(array_keys($item->getDirty()), ['updated_at']));
            $item->save();
            if ($changed !== []) {
                $activityLogger->log('menu_items.updated', $item, ['fields' => $changed]);
            }
            $this->notice = "Item \"{$item->label}\" disimpan.";
        }

        $this->resetForm();
        unset($this->tree, $this->parentOptions);
    }

    public function move(int $itemId, string $direction, ActivityLogger $activityLogger): void
    {
        $this->authorize('update', $this->menu);
        abort_unless(in_array($direction, ['up', 'down'], true), 400);

        $item = $this->findItem($itemId);
        $siblings = $this->menu->items()->where('parent_id', $item->parent_id)->get();
        $index = $siblings->search(fn (MenuItem $sibling): bool => $sibling->id === $item->id);
        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index === false || ! $siblings->has($swapIndex)) {
            return;
        }

        $ordered = $siblings->values()->all();
        [$ordered[$index], $ordered[$swapIndex]] = [$ordered[$swapIndex], $ordered[$index]];

        DB::transaction(function () use ($ordered): void {
            foreach ($ordered as $position => $sibling) {
                if ($sibling->sort_order !== $position) {
                    $sibling->forceFill(['sort_order' => $position])->save();
                }
            }
        });

        $activityLogger->log('menu_items.reordered', $this->menu, ['item_id' => $item->id, 'direction' => $direction]);
        unset($this->tree);
    }

    public function delete(int $itemId, ActivityLogger $activityLogger): void
    {
        $this->authorize('update', $this->menu);
        $item = $this->findItem($itemId);
        $childCount = $item->children()->count();

        $item->delete();
        $activityLogger->log('menu_items.deleted', $item, ['menu_id' => $this->menuId, 'children_promoted' => $childCount]);

        $this->notice = $childCount > 0
            ? "Item \"{$item->label}\" dihapus; {$childCount} sub-item dipindahkan ke level atas."
            : "Item \"{$item->label}\" dihapus.";
        if ($this->editingId === $itemId) {
            $this->resetForm();
        }
        unset($this->tree, $this->parentOptions);
    }

    public function render()
    {
        return view('livewire.admin.menus.items', [
            'routeTargets' => PublicRoutes::MENU_TARGETS,
            'targets' => MenuItem::TARGETS,
        ])->title('Item Menu: '.$this->menu->name);
    }

    private function findItem(int $itemId): MenuItem
    {
        return MenuItem::query()->where('menu_id', $this->menuId)->findOrFail($itemId);
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'label', 'page_id', 'route_name', 'url', 'parent_id');
        $this->linkType = MenuItem::TYPE_PAGE;
        $this->target = '_self';
        $this->is_active = true;
        $this->resetValidation();
    }
}
