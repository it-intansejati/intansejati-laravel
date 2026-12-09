<?php

namespace App\Livewire\Admin\Roles;

use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * View/edit the permission set of one role. Read-only unless RolePolicy::managePermissions allows it.
 */
#[Layout('layouts.admin')]
class Permissions extends Component
{
    #[Locked]
    public int $roleId;

    /** @var list<string> */
    public array $selected = [];

    public function mount(Role $role): void
    {
        $this->authorize('view', $role);

        $this->roleId = $role->id;
        $this->selected = $role->permissions()->orderBy('slug')->pluck('slug')->all();
    }

    #[Computed]
    public function role(): Role
    {
        return Role::query()->findOrFail($this->roleId);
    }

    #[Computed]
    public function canEdit(): bool
    {
        return auth()->user()->can('managePermissions', $this->role);
    }

    /**
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    #[Computed]
    public function modules(): array
    {
        return PermissionCatalog::modules();
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function defaults(): array
    {
        return PermissionCatalog::rolePermissions()[$this->role->slug] ?? [];
    }

    #[Computed]
    public function differsFromDefault(): bool
    {
        $current = $this->selected;
        $defaults = $this->defaults;
        sort($current);
        sort($defaults);

        return $current !== $defaults;
    }

    public function resetToDefault(): void
    {
        $this->authorize('managePermissions', $this->role);
        $this->selected = $this->defaults;
    }

    public function save(ActivityLogger $activityLogger): void
    {
        $role = $this->role;
        $this->authorize('managePermissions', $role);

        $known = array_keys(PermissionCatalog::permissions());
        $this->validate(['selected' => ['array'], 'selected.*' => ['string', 'in:'.implode(',', $known)]]);

        $before = $role->permissions()->pluck('slug')->all();
        $after = array_values(array_unique($this->selected));

        DB::transaction(function () use ($role, $before, $after, $activityLogger): void {
            $role->permissions()->sync(Permission::query()->whereIn('slug', $after)->pluck('id')->all());

            $added = array_values(array_diff($after, $before));
            $removed = array_values(array_diff($before, $after));
            if ($added !== [] || $removed !== []) {
                $activityLogger->log('roles.permissions_changed', $role, ['added' => $added, 'removed' => $removed]);
            }
        });

        session()->flash('status', "Permission role {$role->name} disimpan.");
        $this->redirectRoute('admin.roles.index');
    }

    public function render()
    {
        return view('livewire.admin.roles.permissions')->title('Permission: '.$this->role->name);
    }
}
