<?php

namespace App\Livewire\Admin\Roles;

use App\Models\Role;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Role & Permission')]
class Index extends Component
{
    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Role::class);
        $this->notice = session('status');
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::query()->withCount(['users', 'permissions'])->orderBy('id')->get();
    }

    public function render()
    {
        return view('livewire.admin.roles.index');
    }
}
