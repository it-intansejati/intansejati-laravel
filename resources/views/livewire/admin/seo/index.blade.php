<div class="space-y-5">
    <x-admin.page-header title="SEO" description="Metadata mesin pencari dan media sosial untuk semua konten." />

    <x-admin.alert type="success" :message="$notice" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <label class="text-sm">
            <span class="text-slate-600">Jenis konten</span>
            <select wire:model.live="type" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                @foreach ($types as $value => $definition)
                    <option value="{{ $value }}">{{ $definition[2] }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Judul atau slug" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="flex items-end gap-2 text-sm text-slate-700">
            <input wire:model.live="missingOnly" type="checkbox" class="mb-2.5 rounded border-slate-300">
            <span class="mb-2">Hanya yang meta title/description belum lengkap</span>
        </label>
    </div>

    @if ($editingId !== null)
        <form wire:submit="save" class="space-y-4" novalidate>
            <p class="text-sm font-semibold text-slate-900">Ubah SEO: {{ $this->editingTitle }}</p>
            @include('livewire.admin.partials.seo-fields')
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="cancel" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan SEO</button>
            </div>
        </form>
        @include('livewire.admin.partials.media-picker')
    @endif

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->items->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Tidak ada konten{{ $search !== '' || $missingOnly ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->items as $item)
                    @php($seo = $item->seo)
                    <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center" wire:key="seo-{{ $type }}-{{ $item->id }}">
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="font-medium text-slate-900">{{ $item->getAttribute($types[$type][1]) }}</p>
                            <p class="text-slate-500">{{ $types[$type][3] }}{{ $item->slug }}</p>
                            <p class="mt-1 text-xs">
                                <span @class(['text-emerald-700' => filled($seo?->meta_title), 'text-amber-700' => blank($seo?->meta_title)])>
                                    Meta title {{ filled($seo?->meta_title) ? '✓' : 'belum diisi' }}
                                </span>
                                ·
                                <span @class(['text-emerald-700' => filled($seo?->meta_description), 'text-amber-700' => blank($seo?->meta_description)])>
                                    Description {{ filled($seo?->meta_description) ? '✓' : 'belum diisi' }}
                                </span>
                                @if ($seo?->robots) · <span class="text-slate-600">{{ $seo->robots }}</span> @endif
                            </p>
                        </div>
                        @can('update', new \App\Models\SeoMetadata)
                            <button type="button" wire:click="edit({{ $item->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah SEO</button>
                        @endcan
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->items->links() }}</div>
        @endif
    </div>
</div>
