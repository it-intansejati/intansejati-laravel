<div class="max-w-5xl space-y-5">
    <x-admin.page-header :title="$pageId ? 'Ubah halaman' : 'Tambah halaman'">
        <x-slot:actions>
            <a href="{{ route('admin.pages.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form wire:submit="save" class="space-y-5" novalidate>
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6 lg:col-span-2">
                <div>
                    <label for="title" class="block text-sm font-medium text-slate-700">Judul</label>
                    <input wire:model.live.debounce.500ms="title" id="title" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
                    <div class="mt-1 flex rounded-md border border-slate-300">
                        <span class="flex items-center border-r border-slate-300 bg-slate-50 px-3 text-sm text-slate-500">/</span>
                        <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="block w-full rounded-r-md px-3 py-2 text-sm">
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Huruf kecil, angka, tanda hubung. Slug halaman yang dihapus tetap dicadangkan.</p>
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="excerpt" class="block text-sm font-medium text-slate-700">Ringkasan</label>
                    <textarea wire:model="excerpt" id="excerpt" rows="2" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('excerpt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="body" class="block text-sm font-medium text-slate-700">Isi halaman (HTML)</label>
                    <textarea wire:model="body" id="body" rows="16" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm"></textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Tag yang diizinkan: p, h2–h4, strong, em, u, s, ul, ol, li, blockquote, a, hr, table. Tag dan atribut lain (termasuk script, style, onclick) dibuang otomatis saat disimpan.
                    </p>
                    @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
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
                        <p class="mt-1 text-xs text-slate-500">Perubahan status memerlukan izin publikasi.</p>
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
                    <label for="template" class="block text-sm font-medium text-slate-700">Template</label>
                    <select wire:model="template" id="template" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($templates as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @include('livewire.admin.partials.media-field', ['property' => 'featured_media_id', 'label' => 'Gambar utama', 'media' => $this->featuredMedia])
            </div>
        </div>

        @include('livewire.admin.partials.seo-fields')

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.pages.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
