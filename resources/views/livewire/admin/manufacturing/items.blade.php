<div class="space-y-5">
    <x-admin.page-header :title="'Item: '.$section->title" description="Item seperti tahapan proses atau mesin di dalam section ini.">
        <x-slot:actions>
            <a href="{{ route('admin.manufacturing.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Semua section</a>
            @can('create', \App\Models\ManufacturingItem::class)
                <a href="{{ route('admin.manufacturing.items.create', $section) }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah item</a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <label class="flex items-center gap-2 text-sm text-slate-700">
        <input wire:model.live="trashed" type="checkbox" class="rounded border-slate-300">
        Tampilkan item terhapus
    </label>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->items->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">{{ $trashed ? 'Tidak ada item terhapus.' : 'Belum ada item di section ini.' }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Item</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Gambar</th>
                            <th scope="col" class="px-4 py-3">Urutan</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->items as $item)
                            <tr wire:key="item-{{ $item->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $item->title }}</div>
                                    <div class="text-slate-500">{{ $item->slug }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($item->trashed())
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                    @else
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs',
                                            'bg-emerald-100 text-emerald-800' => $item->status === \App\Enums\PublicationStatus::Published,
                                            'bg-slate-100 text-slate-700' => $item->status === \App\Enums\PublicationStatus::Draft,
                                            'bg-amber-100 text-amber-800' => $item->status === \App\Enums\PublicationStatus::Archived,
                                        ])>{{ $item->status->label() }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->media_count }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $item->sort_order }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($item->trashed())
                                            @can('restore', $item)
                                                <button type="button" wire:click="restore({{ $item->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                            @endcan
                                        @else
                                            @can('update', $item)
                                                <a href="{{ route('admin.manufacturing.items.edit', $item) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                            @endcan
                                            @can('delete', $item)
                                                <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus item {{ $item->title }}? Item dapat dipulihkan."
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
        @endif
    </div>
</div>
