<div class="max-w-4xl space-y-5">
    <x-admin.page-header :title="$sectionId ? 'Ubah section manufaktur' : 'Tambah section manufaktur'" description="Isi hanya informasi proses dan fasilitas yang sudah diverifikasi.">
        <x-slot:actions>
            <a href="{{ route('admin.manufacturing.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form wire:submit="save" class="space-y-5" novalidate>
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6 lg:col-span-2">
                <div>
                    <label for="title" class="block text-sm font-medium text-slate-700">Judul section</label>
                    <input wire:model.live.debounce.500ms="title" id="title" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
                    <div class="mt-1 flex rounded-md border border-slate-300">
                        <span class="flex items-center border-r border-slate-300 bg-slate-50 px-3 text-sm text-slate-500">/manufaktur/</span>
                        <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="block w-full rounded-r-md px-3 py-2 text-sm">
                    </div>
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea wire:model="description" id="description" rows="5" maxlength="2000" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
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
                        <p class="mt-1 text-xs text-slate-500">Perubahan status memerlukan izin publikasi manufaktur.</p>
                    @endunless
                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sort_order" class="block text-sm font-medium text-slate-700">Urutan</label>
                    <input wire:model="sort_order" id="sort_order" type="number" min="0" max="65535" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('sort_order') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                @include('livewire.admin.partials.media-field', ['property' => 'featured_media_id', 'label' => 'Gambar section', 'media' => $this->featuredMedia])
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.manufacturing.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
