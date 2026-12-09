<div class="space-y-5">
    <x-admin.page-header title="Galeri" description="Album foto yang ditampilkan di halaman Galeri.">
        @can('create', \App\Models\Gallery::class)
            <x-slot:actions>
                <a href="{{ route('admin.galleries.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah galeri</a>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Judul atau slug" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Status</span>
            <select wire:model.live="status" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua (belum dihapus)</option>
                @foreach (\App\Enums\PublicationStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
                <option value="trashed">Terhapus</option>
            </select>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->galleries->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada galeri{{ $search !== '' || $status !== '' ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->galleries as $gallery)
                    <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center" wire:key="gallery-{{ $gallery->id }}">
                        @if ($gallery->coverMedia)
                            <img src="{{ $gallery->coverMedia->publicUrl() }}" alt="" class="h-16 w-24 shrink-0 rounded bg-slate-100 object-cover">
                        @else
                            <div class="flex h-16 w-24 shrink-0 items-center justify-center rounded bg-slate-100 text-xs text-slate-400">Tanpa sampul</div>
                        @endif
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-medium text-slate-900">{{ $gallery->title }}</p>
                            <p class="text-slate-500">{{ $gallery->slug }} · {{ $gallery->items_count }} gambar · urutan {{ $gallery->sort_order }}</p>
                            <p class="mt-1">
                                @if ($gallery->trashed())
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                @else
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-xs',
                                        'bg-emerald-100 text-emerald-800' => $gallery->status === \App\Enums\PublicationStatus::Published,
                                        'bg-slate-100 text-slate-700' => $gallery->status === \App\Enums\PublicationStatus::Draft,
                                        'bg-amber-100 text-amber-800' => $gallery->status === \App\Enums\PublicationStatus::Archived,
                                    ])>{{ $gallery->status->label() }}</span>
                                    @if ($gallery->status === \App\Enums\PublicationStatus::Published && $gallery->published_at?->isFuture())
                                        <span class="ml-1 text-xs text-slate-500">terjadwal</span>
                                    @endif
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($gallery->trashed())
                                @can('restore', $gallery)
                                    <button type="button" wire:click="restore({{ $gallery->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                @endcan
                            @else
                                @can('update', $gallery)
                                    <a href="{{ route('admin.galleries.edit', $gallery) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                @endcan
                                @can('delete', $gallery)
                                    <button type="button" wire:click="delete({{ $gallery->id }})" wire:confirm="Hapus galeri {{ $gallery->title }}? Galeri dapat dipulihkan."
                                            class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                @endcan
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->galleries->links() }}</div>
        @endif
    </div>
</div>
