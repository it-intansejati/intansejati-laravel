<div class="space-y-5">
    <x-admin.page-header title="Manufaktur" description="Section proses produksi (misalnya pra-cetak, pencetakan, finishing, peralatan) beserta itemnya.">
        @can('create', \App\Models\ManufacturingSection::class)
            <x-slot:actions>
                <a href="{{ route('admin.manufacturing.sections.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah section</a>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    <label class="flex items-center gap-2 text-sm text-slate-700">
        <input wire:model.live="trashed" type="checkbox" class="rounded border-slate-300">
        Tampilkan section terhapus
    </label>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->sections->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">{{ $trashed ? 'Tidak ada section terhapus.' : 'Belum ada section manufaktur.' }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Section</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Item</th>
                            <th scope="col" class="px-4 py-3">Urutan</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->sections as $section)
                            <tr wire:key="section-{{ $section->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $section->title }}</div>
                                    <div class="text-slate-500">/manufaktur/{{ $section->slug }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($section->trashed())
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                    @else
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs',
                                            'bg-emerald-100 text-emerald-800' => $section->status === \App\Enums\PublicationStatus::Published,
                                            'bg-slate-100 text-slate-700' => $section->status === \App\Enums\PublicationStatus::Draft,
                                            'bg-amber-100 text-amber-800' => $section->status === \App\Enums\PublicationStatus::Archived,
                                        ])>{{ $section->status->label() }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $section->items_count }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $section->sort_order }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($section->trashed())
                                            @can('restore', $section)
                                                <button type="button" wire:click="restore({{ $section->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                            @endcan
                                        @else
                                            <a href="{{ route('admin.manufacturing.items', $section) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Item</a>
                                            @can('update', $section)
                                                <a href="{{ route('admin.manufacturing.sections.edit', $section) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                            @endcan
                                            @can('delete', $section)
                                                <button type="button" wire:click="delete({{ $section->id }})" wire:confirm="Hapus section {{ $section->title }}? Section dapat dipulihkan."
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
