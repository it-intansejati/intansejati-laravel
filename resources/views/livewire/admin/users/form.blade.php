<div class="max-w-3xl space-y-5">
    <x-admin.page-header :title="$userId ? 'Ubah pengguna' : 'Tambah pengguna'">
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="error" :message="$errorMessage" />

    <form wire:submit="save" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" novalidate>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="block text-sm font-medium text-slate-700">Nama</label>
                <input wire:model="name" id="name" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input wire:model="email" id="email" type="email" maxlength="191" required autocomplete="off" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">
                    Password {{ $userId ? '(kosongkan bila tidak diubah)' : '' }}
                </label>
                <input wire:model="password" id="password" type="password" autocomplete="new-password" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol.</p>
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Ulangi password</label>
                <input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <label class="flex items-start gap-2 text-sm text-slate-700">
            <input wire:model="is_active" type="checkbox" class="mt-0.5 rounded border-slate-300" @disabled($this->isSelf)>
            <span>
                Akun aktif
                @if ($this->isSelf)
                    <span class="block text-xs text-slate-500">Anda tidak dapat menonaktifkan akun Anda sendiri.</span>
                @endif
            </span>
        </label>

        <fieldset>
            <legend class="text-sm font-medium text-slate-700">Role</legend>
            @if (! $this->canManageRoles)
                <p class="mt-1 text-sm text-slate-500">Anda tidak memiliki izin mengubah role pengguna ini.</p>
            @endif
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                @foreach ($this->roles as $roleOption)
                    @php($locked = ! $this->canManageRoles || ($roleOption->slug === \App\Models\Role::SUPER_ADMIN && ! auth()->user()->isSuperAdmin()))
                    <label wire:key="role-{{ $roleOption->id }}" @class(['flex items-start gap-2 rounded-md border border-slate-200 p-3 text-sm', 'opacity-60' => $locked])>
                        <input wire:model="roleIds" type="checkbox" value="{{ $roleOption->id }}" class="mt-0.5 rounded border-slate-300" @disabled($locked)>
                        <span class="font-medium text-slate-800">{{ $roleOption->name }}</span>
                    </label>
                @endforeach
            </div>
            @error('roleIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </fieldset>

        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <a href="{{ route('admin.users.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>
</div>
