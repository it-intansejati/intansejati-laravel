<div class="max-w-5xl space-y-5">
    <x-admin.page-header :title="$itemId ? 'Ubah item manufaktur' : 'Tambah item manufaktur'" description="Isi hanya informasi proses, mesin, atau kapasitas yang sudah diverifikasi.">
        <x-slot:actions>
            @if ($section_id)
                <a href="{{ route('admin.manufacturing.items', $section_id) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <form wire:submit="save" class="space-y-5" novalidate>
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6 lg:col-span-2">
                <div>
                    <label for="title" class="block text-sm font-medium text-slate-700">Judul item</label>
                    <input wire:model.live.debounce.500ms="title" id="title" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
                    <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Unik untuk semua item manufaktur, termasuk yang dihapus.</p>
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi (HTML)</label>
                    <textarea wire:model="description" id="description" rows="10" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm"></textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Tag yang diizinkan: p, h2–h4, strong, em, u, s, ul, ol, li, blockquote, a, hr, table. Tag dan atribut lain dibuang otomatis saat disimpan.
                    </p>
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <div>
                    <label for="section_id" class="block text-sm font-medium text-slate-700">Section</label>
                    <select wire:model="section_id" id="section_id" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($this->sectionOptions as $option)
                            <option value="{{ $option->id }}">{{ $option->title }}</option>
                        @endforeach
                    </select>
                    @error('section_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700">Status</label>
                    <select wire:model="status" id="status" @disabled(! $this->canPublish) class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @unless ($this->canPublish)
                        <p class="mt-1 text-xs text-slate-500">Perubahan status memerlukan izin publikasi manufaktur.</p>
                    @endunless
                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sort_order" class="block text-sm font-medium text-slate-700">Urutan</label>
                    <input wire:model="sort_order" id="sort_order" type="number" min="0" max="65535" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('sort_order') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="media-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="media-heading" class="text-base font-semibold text-slate-900">Gambar</h2>
                    <p class="text-xs text-slate-500">Maksimal {{ \App\Livewire\Admin\Manufacturing\ItemForm::MAX_MEDIA }} gambar dari Media Library.</p>
                </div>
                <button type="button" wire:click="openMediaPicker('gallery')" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Tambah gambar</button>
            </div>
            @error('mediaRows') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($mediaRows === [])
                <p class="rounded-md border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Belum ada gambar.</p>
            @else
                <ul class="space-y-3" role="list">
                    @foreach ($mediaRows as $index => $row)
                        @php($media = $this->selectedMedia->get($row['media_id']))
                        <li class="flex flex-col gap-3 rounded-md border border-slate-200 p-3 sm:flex-row sm:items-center" wire:key="media-{{ $row['media_id'] }}">
                            @if ($media)
                                <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" class="h-16 w-16 shrink-0 rounded bg-slate-100 object-cover">
                            @else
                                <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded bg-slate-100 text-xs text-slate-500">Tidak tersedia</div>
                            @endif
                            <label class="flex-1 text-xs text-slate-600">Keterangan
                                <input wire:model="mediaRows.{{ $index }}.caption" type="text" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                @error("mediaRows.{$index}.media_id") <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                            </label>
                            <div class="flex gap-1">
                                <button type="button" wire:click="moveMedia({{ $index }}, 'up')" @disabled($loop->first) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Naikkan">↑</button>
                                <button type="button" wire:click="moveMedia({{ $index }}, 'down')" @disabled($loop->last) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Turunkan">↓</button>
                                <button type="button" wire:click="removeMedia({{ $index }})" class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Lepas</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="flex justify-end gap-2">
            @if ($section_id)
                <a href="{{ route('admin.manufacturing.items', $section_id) }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            @endif
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
