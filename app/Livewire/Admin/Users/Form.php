<?php

namespace App\Livewire\Admin\Users;

use App\Exceptions\AccountRuleViolation;
use App\Models\Role;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.admin')]
class Form extends Component
{
    #[Locked]
    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $is_active = true;

    /** @var list<int> */
    public array $roleIds = [];

    public ?string $errorMessage = null;

    public function mount(?User $user = null): void
    {
        if ($user === null || ! $user->exists) {
            $this->authorize('create', User::class);

            return;
        }

        $this->authorize('update', $user);

        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->is_active = $user->is_active;
        $this->roleIds = $user->roles()->pluck('roles.id')->map(fn ($id): int => (int) $id)->all();
    }

    #[Computed]
    public function editedUser(): ?User
    {
        return $this->userId === null ? null : User::query()->findOrFail($this->userId);
    }

    #[Computed]
    public function canManageRoles(): bool
    {
        $actor = $this->actor();

        return $this->editedUser === null
            ? $actor->hasPermission('users.manage_roles')
            : $actor->can('manageRoles', $this->editedUser);
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::query()->where('is_active', true)->orderBy('id')->get(['id', 'name', 'slug', 'description']);
    }

    #[Computed]
    public function isSelf(): bool
    {
        return $this->userId !== null && $this->userId === $this->actor()->id;
    }

    public function save(UserAccountService $accounts): void
    {
        $this->errorMessage = null;
        $editing = $this->editedUser;

        $editing === null
            ? $this->authorize('create', User::class)
            : $this->authorize('update', $editing);

        $validated = $this->validate();
        $roleIds = $this->canManageRoles ? array_map('intval', $validated['roleIds'] ?? []) : null;

        try {
            if ($editing === null) {
                $accounts->create(
                    ['name' => $validated['name'], 'email' => $validated['email'], 'password' => $validated['password'], 'is_active' => $validated['is_active']],
                    $roleIds ?? [],
                    $this->actor(),
                );
                session()->flash('status', 'Pengguna dibuat.');
            } else {
                $accounts->update(
                    $editing,
                    ['name' => $validated['name'], 'email' => $validated['email'], 'password' => $validated['password'] ?: null, 'is_active' => $this->isSelf ? true : $validated['is_active']],
                    $roleIds,
                    $this->actor(),
                );
                session()->flash('status', 'Perubahan pengguna disimpan.');
            }
        } catch (AccountRuleViolation $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->redirectRoute('admin.users.index');
    }

    public function render()
    {
        return view('livewire.admin.users.form')
            ->title($this->userId === null ? 'Tambah Pengguna' : 'Ubah Pengguna');
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')->ignore($this->userId)],
            'password' => [
                $this->userId === null ? 'required' : 'nullable',
                'string',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
            ],
            'is_active' => ['boolean'],
            'roleIds' => ['array'],
            'roleIds.*' => ['integer', Rule::exists('roles', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain (termasuk akun yang dihapus).',
            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return ['name' => 'nama', 'password' => 'password', 'roleIds' => 'role'];
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
