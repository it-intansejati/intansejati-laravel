<div class="max-w-5xl space-y-5">
    <x-admin.page-header :title="$galleryId ? 'Ubah galeri' : 'Tambah galeri'">
        <x-slot:actions>
            <a href="{{ route('admin.galleries.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form wire:submit="save" class="space-y-5" novalidate>
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6 lg:col-span-2">
                <div>
                    <label for="title" class="block text-sm font-medium text-slate-700">Judul galeri</label>
                    <input wire:model.live.debounce.500ms="title" id="title" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
                    <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Huruf kecil, angka, tanda hubung. Slug galeri yang dihapus tetap dicadangkan.</p>
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea wire:model="description" id="description" rows="4" maxlength="2000" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <p class="mt-1 text-xs text-slate-500">Teks biasa, tanpa HTML.</p>
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700">Status</label>
                    <select wire:model="status" id="status" @disabled(! $this->canPublish) class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @unless ($this->canPublish)
                        <p class="mt-1 text-xs text-slate-500">Perubahan status memerlukan izin publikasi galeri.</p>
                    @endunless
                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="published_at" class="block text-sm font-medium text-slate-700">Waktu terbit (WIB)</label>
                    <input wire:model="published_at" id="published_at" type="datetime-local" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Kosongkan untuk "sekarang" saat diterbitkan. Waktu di masa depan = terjadwal.</p>
                    @error('published_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sort_order" class="block text-sm font-medium text-slate-700">Urutan</label>
                    <input wire:model="sort_order" id="sort_order" type="number" min="0" max="65535" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('sort_order') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                @include('livewire.admin.partials.media-field', ['property' => 'cover_media_id', 'label' => 'Sampul', 'media' => $this->coverMedia])
            </div>
        </div>

        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="items-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="items-heading" class="text-base font-semibold text-slate-900">Gambar</h2>
                    <p class="text-xs text-slate-500">Maksimal {{ \App\Livewire\Admin\Galleries\Form::MAX_ITEMS }} gambar dari Media Library.</p>
                </div>
                <button type="button" wire:click="openMediaPicker('gallery')" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Tambah gambar</button>
            </div>
            @error('items') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($items === [])
                <p class="rounded-md border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Belum ada gambar.</p>
            @else
                <ul class="space-y-3" role="list">
                    @foreach ($items as $index => $item)
                        @php($media = $this->itemMedia->get($item['media_id']))
                        <li class="flex flex-col gap-3 rounded-md border border-slate-200 p-3 sm:flex-row" wire:key="item-{{ $item['media_id'] }}">
                            @if ($media)
                                <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" class="h-20 w-20 shrink-0 rounded bg-slate-100 object-cover">
                            @else
                                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded bg-slate-100 text-xs text-slate-500">Tidak tersedia</div>
                            @endif
                            <div class="grid flex-1 gap-2 sm:grid-cols-2">
                                <label class="text-xs text-slate-600">Keterangan
                                    <input wire:model="items.{{ $index }}.caption" type="text" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                </label>
                                <label class="text-xs text-slate-600">Alt text khusus galeri
                                    <input wire:model="items.{{ $index }}.alt_text" type="text" maxlength="255" placeholder="{{ $media?->alt_text ?? 'Alt dari Media Library' }}" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                </label>
                                @error("items.{$index}.media_id") <p class="text-sm text-red-600 sm:col-span-2">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex items-start gap-1">
                                <button type="button" wire:click="moveItem({{ $index }}, 'up')" @disabled($loop->first) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Naikkan">↑</button>
                                <button type="button" wire:click="moveItem({{ $index }}, 'down')" @disabled($loop->last) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Turunkan">↓</button>
                                <button type="button" wire:click="removeItem({{ $index }})" class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Lepas</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @include('livewire.admin.partials.seo-fields')

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.galleries.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
