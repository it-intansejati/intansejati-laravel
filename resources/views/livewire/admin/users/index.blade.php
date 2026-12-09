<div class="space-y-5">
    <x-admin.page-header title="Pengguna" description="Kelola akun admin, role, dan status akses.">
        @can('create', \App\Models\User::class)
            <x-slot:actions>
                <a href="{{ route('admin.users.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah pengguna</a>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nama atau email"
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Role</span>
            <select wire:model.live="role" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua role</option>
                @foreach ($this->roles as $roleOption)
                    <option value="{{ $roleOption->slug }}">{{ $roleOption->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Status</span>
            <select wire:model.live="status" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua (belum dihapus)</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
                <option value="trashed">Terhapus</option>
            </select>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->users->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Tidak ada pengguna yang cocok dengan filter.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Role</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Login terakhir</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->users as $user)
                            <tr wire:key="user-{{ $user->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $user->name }}</div>
                                    <div class="text-slate-500">{{ $user->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($user->trashed())
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                    @elseif ($user->is_active)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-800">Aktif</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs text-amber-800">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $user->last_login_at?->timezone(config('app.business_timezone'))->format('d M Y H:i') ?? '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($user->trashed())
                                            @can('restore', $user)
                                                <button type="button" wire:click="restore({{ $user->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                            @endcan
                                        @else
                                            @can('update', $user)
                                                <a href="{{ route('admin.users.edit', $user) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                                @if ($user->isNot(auth()->user()))
                                                    @if ($user->is_active)
                                                        <button type="button" wire:click="deactivate({{ $user->id }})" wire:confirm="Nonaktifkan {{ $user->name }}? Semua sesinya akan diakhiri."
                                                                class="rounded border border-amber-300 px-2 py-1 text-xs text-amber-800 hover:bg-amber-50">Nonaktifkan</button>
                                                    @else
                                                        <button type="button" wire:click="activate({{ $user->id }})" class="rounded border border-emerald-300 px-2 py-1 text-xs text-emerald-800 hover:bg-emerald-50">Aktifkan</button>
                                                    @endif
                                                @endif
                                            @endcan
                                            @can('delete', $user)
                                                <button type="button" wire:click="delete({{ $user->id }})" wire:confirm="Hapus {{ $user->name }}? Akun dapat dipulihkan kemudian."
                                                        class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->users->links() }}</div>
        @endif
    </div>
</div>
