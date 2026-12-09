<div class="space-y-5">
    <x-admin.page-header title="Menu" description="Navigasi website. Satu menu untuk setiap lokasi (header, footer).">
        @can('create', \App\Models\Menu::class)
            <x-slot:actions>
                <a href="{{ route('admin.menus.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah menu</a>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->menus->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada menu. Buat menu "Header" dan "Footer" untuk navigasi website.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Menu</th>
                            <th scope="col" class="px-4 py-3">Lokasi</th>
                            <th scope="col" class="px-4 py-3">Item</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->menus as $menu)
                            <tr wire:key="menu-{{ $menu->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $menu->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $menu->slug }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ \App\Models\Menu::LOCATIONS[$menu->location] ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $menu->items_count }}</td>
                                <td class="px-4 py-3">
                                    <span @class(['rounded-full px-2 py-0.5 text-xs', 'bg-emerald-100 text-emerald-800' => $menu->isActive(), 'bg-slate-100 text-slate-700' => ! $menu->isActive()])>
                                        {{ $menu->isActive() ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('admin.menus.items', $menu) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Item</a>
                                        @can('update', $menu)
                                            <a href="{{ route('admin.menus.edit', $menu) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                        @endcan
                                        @can('delete', $menu)
                                            <button type="button" wire:click="delete({{ $menu->id }})" wire:confirm="Hapus menu {{ $menu->name }} beserta {{ $menu->items_count }} item? Tindakan ini tidak dapat dibatalkan."
                                                    class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
