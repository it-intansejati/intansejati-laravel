<?php

namespace App\Livewire\Admin\Users;

use App\Exceptions\AccountRuleViolation;
use App\Models\Role;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Pengguna')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $role = '';

    /** active | inactive | trashed | '' (all non-deleted) */
    #[Url(except: '')]
    public string $status = '';

    public ?string $notice = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
        $this->notice = session('status');
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role', 'status'], true)) {
            $this->resetPage();
        }
    }

    /**
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $search = trim($this->search);

        return User::query()
            ->with('roles')
            ->when($this->status === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($this->role !== '', fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('slug', $this->role)))
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderBy('name')
            ->paginate(15);
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::query()->orderBy('name')->get(['id', 'name', 'slug']);
    }

    public function activate(int $userId, UserAccountService $accounts): void
    {
        $this->runAccountAction($userId, 'update', fn (User $user) => $accounts->setActive($user, true, $this->actor()), 'Pengguna diaktifkan.');
    }

    public function deactivate(int $userId, UserAccountService $accounts): void
    {
        $this->runAccountAction($userId, 'update', fn (User $user) => $accounts->setActive($user, false, $this->actor()), 'Pengguna dinonaktifkan dan sesinya diakhiri.');
    }

    public function delete(int $userId, UserAccountService $accounts): void
    {
        $this->runAccountAction($userId, 'delete', fn (User $user) => $accounts->delete($user, $this->actor()), 'Pengguna dihapus. Data dapat dipulihkan dari filter "Terhapus".');
    }

    public function restore(int $userId, UserAccountService $accounts): void
    {
        $this->runAccountAction($userId, 'restore', fn (User $user) => $accounts->restore($user), 'Pengguna dipulihkan.');
    }

    public function render()
    {
        return view('livewire.admin.users.index');
    }

    private function runAccountAction(int $userId, string $ability, callable $action, string $successMessage): void
    {
        $this->reset('notice', 'errorMessage');

        $user = User::withTrashed()->findOrFail($userId);
        $this->authorize($ability, $user);

        try {
            $action($user);
            $this->notice = $successMessage;
        } catch (AccountRuleViolation $exception) {
            $this->errorMessage = $exception->getMessage();
        }

        unset($this->users);
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
