<?php

namespace App\Livewire\Admin\Menus;

use App\Models\Menu;
use App\Services\ActivityLogger;
use App\Support\ContentSlug;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Form extends Component
{
    #[Locked]
    public ?int $menuId = null;

    #[Locked]
    public string $originalStatus = Menu::STATUS_INACTIVE;

    public string $name = '';

    public string $slug = '';

    public bool $slugEdited = false;

    public string $location = '';

    public string $status = Menu::STATUS_INACTIVE;

    public function mount(?Menu $menu = null): void
    {
        if ($menu === null || ! $menu->exists) {
            $this->authorize('create', Menu::class);

            return;
        }

        $this->authorize('update', $menu);

        $this->menuId = $menu->id;
        $this->name = $menu->name;
        $this->slug = $menu->slug;
        $this->slugEdited = true;
        $this->location = (string) $menu->location;
        $this->status = $menu->status;
        $this->originalStatus = $menu->status;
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

    #[Computed]
    public function canPublish(): bool
    {
        return (bool) Auth::user()?->can('publish', Menu::class);
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $menu = $this->menuId === null ? null : Menu::query()->findOrFail($this->menuId);
        $menu === null ? $this->authorize('create', Menu::class) : $this->authorize('update', $menu);

        $statusChanges = $menu === null ? $this->status !== Menu::STATUS_INACTIVE : $this->status !== $this->originalStatus;
        if ($statusChanges) {
            $this->authorize('publish', Menu::class);
        }

        $this->slug = trim($this->slug);
        $validated = $this->validate(
            [
                'name' => ['required', 'string', 'max:191'],
                'slug' => ContentSlug::rules('menus', $this->menuId),
                'location' => ['nullable', Rule::in(array_keys(Menu::LOCATIONS)), Rule::unique('menus', 'location')->ignore($this->menuId)],
                'status' => ['required', Rule::in(array_keys(Menu::statusOptions()))],
            ],
            [
                'name.required' => 'Nama menu wajib diisi.',
                'location.unique' => 'Lokasi ini sudah dipakai menu lain. Satu lokasi hanya untuk satu menu.',
                ...ContentSlug::messages(),
            ],
        );

        $attributes = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'location' => $validated['location'] ?: null,
            'status' => $validated['status'],
        ];

        if ($menu === null) {
            $menu = Menu::create($attributes);
            $activityLogger->log('menus.created', $menu, ['location' => $menu->location, 'status' => $menu->status]);
            session()->flash('status', 'Menu dibuat. Tambahkan item menu di bawah ini.');
            $this->redirectRoute('admin.menus.items', $menu);

            return;
        }

        $menu->fill($attributes);
        $changed = array_values(array_diff(array_keys($menu->getDirty()), ['updated_at']));
        $menu->save();
        if ($changed !== []) {
            $activityLogger->log('menus.updated', $menu, ['fields' => $changed]);
        }

        session()->flash('status', 'Menu disimpan.');
        $this->redirectRoute('admin.menus.index');
    }

    public function render()
    {
        return view('livewire.admin.menus.form', [
            'locations' => Menu::LOCATIONS,
            'statuses' => Menu::statusOptions(),
        ])->title($this->menuId === null ? 'Tambah Menu' : 'Ubah Menu');
    }
}
