<div class="space-y-5">
    <x-admin.page-header title="Role & Permission"
                         description="Tujuh role final sesuai keputusan arsitektur. Role tidak dapat ditambah atau dihapus; permission per role dapat diatur oleh pengguna berwenang." />

    <x-admin.alert type="success" :message="$notice" />

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Role</th>
                        <th scope="col" class="px-4 py-3">Pengguna</th>
                        <th scope="col" class="px-4 py-3">Permission</th>
                        <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($this->roles as $role)
                        <tr wire:key="role-{{ $role->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $role->name }}</div>
                                <div class="text-xs text-slate-500">{{ $role->slug }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $role->users_count }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $role->slug === \App\Models\Role::SUPER_ADMIN ? 'Semua (bypass)' : $role->permissions_count }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.roles.permissions', $role) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">
                                    @can('managePermissions', $role) Atur permission @else Lihat @endcan
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
