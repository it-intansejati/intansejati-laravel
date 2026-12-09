<div class="max-w-5xl space-y-5">
    <x-admin.page-header :title="$productId ? 'Ubah produk' : 'Tambah produk'" description="Isi hanya informasi produk yang sudah diverifikasi.">
        <x-slot:actions>
            <a href="{{ route('admin.products.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form wire:submit="save" class="space-y-5" novalidate>
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6 lg:col-span-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Nama produk</label>
                    <input wire:model.live.debounce.500ms="name" id="name" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
                        <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Dipakai di /produk/{kategori}/{slug}.</p>
                        @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="sku" class="block text-sm font-medium text-slate-700">SKU <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input wire:model.blur="sku" id="sku" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @error('sku') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="excerpt" class="block text-sm font-medium text-slate-700">Ringkasan</label>
                    <textarea wire:model="excerpt" id="excerpt" rows="2" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('excerpt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi (HTML)</label>
                    <textarea wire:model="description" id="description" rows="12" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm"></textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Tag yang diizinkan: p, h2–h4, strong, em, u, s, ul, ol, li, blockquote, a, hr, table. Tag dan atribut lain dibuang otomatis saat disimpan.
                    </p>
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
                        <p class="mt-1 text-xs text-slate-500">Perubahan status memerlukan izin publikasi produk.</p>
                    @endunless
                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="published_at" class="block text-sm font-medium text-slate-700">Waktu terbit (WIB)</label>
                    <input wire:model="published_at" id="published_at" type="datetime-local" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Kosongkan untuk "sekarang" saat diterbitkan. Waktu di masa depan = terjadwal.</p>
                    @error('published_at') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-start gap-2 text-sm text-slate-700">
                    <input wire:model="is_featured" type="checkbox" @disabled(! $this->canFeature) class="mt-0.5 rounded border-slate-300 disabled:opacity-50">
                    <span>
                        Produk unggulan
                        @unless ($this->canFeature)
                            <span class="block text-xs text-slate-500">Memerlukan izin menandai produk unggulan.</span>
                        @endunless
                    </span>
                </label>
                @include('livewire.admin.partials.media-field', ['property' => 'featured_media_id', 'label' => 'Gambar utama', 'media' => $this->featuredMedia])

                <fieldset>
                    <legend class="block text-sm font-medium text-slate-700">Kategori</legend>
                    @if ($this->categoryOptions->isEmpty())
                        <p class="mt-1 text-sm text-slate-500">Belum ada kategori.</p>
                    @else
                        <div class="mt-1 max-h-64 space-y-1 overflow-y-auto rounded-md border border-slate-200 p-2">
                            @foreach ($this->categoryOptions as $option)
                                <label class="flex items-center gap-2 text-sm text-slate-800" wire:key="category-option-{{ $option->id }}">
                                    <input wire:model="categoryIds" type="checkbox" value="{{ $option->id }}" class="rounded border-slate-300">
                                    {{ $option->name }}
                                    @if ($option->status !== \App\Enums\PublicationStatus::Published) <span class="text-xs text-slate-400">({{ $option->status->label() }})</span> @endif
                                </label>
                                @foreach ($option->children as $child)
                                    <label class="flex items-center gap-2 pl-5 text-sm text-slate-700" wire:key="category-option-{{ $child->id }}">
                                        <input wire:model="categoryIds" type="checkbox" value="{{ $child->id }}" class="rounded border-slate-300">
                                        {{ $child->name }}
                                        @if ($child->status !== \App\Enums\PublicationStatus::Published) <span class="text-xs text-slate-400">({{ $child->status->label() }})</span> @endif
                                    </label>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                    @error('categoryIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('categoryIds.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </fieldset>
            </div>
        </div>

        {{-- Gallery --}}
        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="gallery-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="gallery-heading" class="text-base font-semibold text-slate-900">Galeri gambar</h2>
                    <p class="text-xs text-slate-500">Maksimal {{ \App\Livewire\Admin\Products\Form::MAX_IMAGES }} gambar dari Media Library. Satu gambar dapat ditandai unggulan.</p>
                </div>
                <button type="button" wire:click="openMediaPicker('gallery')" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Tambah gambar</button>
            </div>
            @error('images') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($images === [])
                <p class="rounded-md border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Belum ada gambar galeri.</p>
            @else
                <ul class="space-y-3" role="list">
                    @foreach ($images as $index => $image)
                        @php($media = $this->galleryMedia->get($image['media_id']))
                        <li class="flex flex-col gap-3 rounded-md border border-slate-200 p-3 sm:flex-row" wire:key="image-{{ $image['media_id'] }}">
                            @if ($media)
                                <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" class="h-20 w-20 shrink-0 rounded bg-slate-100 object-cover">
                            @else
                                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded bg-slate-100 text-xs text-slate-500">Tidak tersedia</div>
                            @endif
                            <div class="grid flex-1 gap-2 sm:grid-cols-2">
                                <label class="text-xs text-slate-600">Keterangan
                                    <input wire:model="images.{{ $index }}.caption" type="text" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                </label>
                                <label class="text-xs text-slate-600">Alt text khusus produk
                                    <input wire:model="images.{{ $index }}.alt_text" type="text" maxlength="255" placeholder="{{ $media?->alt_text ?? 'Alt dari Media Library' }}" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                </label>
                                @error("images.{$index}.media_id") <p class="text-sm text-red-600 sm:col-span-2">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex flex-wrap items-start gap-1 sm:flex-col">
                                <button type="button" wire:click="featureImage({{ $index }})" @class([
                                    'rounded border px-2 py-1 text-xs',
                                    'border-indigo-300 bg-indigo-50 text-indigo-800' => $image['is_featured'],
                                    'border-slate-300 hover:bg-slate-50' => ! $image['is_featured'],
                                ]) aria-pressed="{{ $image['is_featured'] ? 'true' : 'false' }}">{{ $image['is_featured'] ? 'Unggulan' : 'Jadikan unggulan' }}</button>
                                <div class="flex gap-1">
                                    <button type="button" wire:click="moveImage({{ $index }}, 'up')" @disabled($loop->first) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Naikkan">↑</button>
                                    <button type="button" wire:click="moveImage({{ $index }}, 'down')" @disabled($loop->last) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Turunkan">↓</button>
                                    <button type="button" wire:click="removeImage({{ $index }})" class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Lepas</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Specifications --}}
        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="spec-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="spec-heading" class="text-base font-semibold text-slate-900">Spesifikasi</h2>
                    <p class="text-xs text-slate-500">Hanya spesifikasi yang sudah diverifikasi. Maksimal {{ \App\Livewire\Admin\Products\Form::MAX_SPECIFICATIONS }} baris.</p>
                </div>
                <button type="button" wire:click="addSpecification" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Tambah baris</button>
            </div>
            @error('specifications') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            @if ($specifications === [])
                <p class="rounded-md border border-dashed border-slate-300 p-4 text-center text-sm text-slate-500">Belum ada spesifikasi.</p>
            @else
                <ul class="space-y-2" role="list">
                    @foreach ($specifications as $index => $specification)
                        <li class="grid gap-2 rounded-md border border-slate-200 p-3 sm:grid-cols-12" wire:key="spec-{{ $index }}">
                            <label class="text-xs text-slate-600 sm:col-span-3">Label
                                <input wire:model="specifications.{{ $index }}.label" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                @error("specifications.{$index}.label") <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                            </label>
                            <label class="text-xs text-slate-600 sm:col-span-5">Nilai
                                <input wire:model="specifications.{{ $index }}.value" type="text" maxlength="5000" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                @error("specifications.{$index}.value") <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                            </label>
                            <label class="text-xs text-slate-600 sm:col-span-2">Satuan
                                <input wire:model="specifications.{{ $index }}.unit" type="text" maxlength="50" class="mt-1 block w-full rounded-md border border-slate-300 px-2 py-1.5 text-sm">
                                @error("specifications.{$index}.unit") <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
                            </label>
                            <div class="flex items-end gap-1 sm:col-span-2 sm:justify-end">
                                <button type="button" wire:click="moveSpecification({{ $index }}, 'up')" @disabled($loop->first) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Naikkan">↑</button>
                                <button type="button" wire:click="moveSpecification({{ $index }}, 'down')" @disabled($loop->last) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Turunkan">↓</button>
                                <button type="button" wire:click="removeSpecification({{ $index }})" class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @include('livewire.admin.partials.seo-fields')

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.products.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
