<div class="max-w-5xl space-y-5">
    <x-admin.page-header :title="$articleId ? 'Ubah artikel' : 'Tambah artikel'" :description="$this->authorName ? 'Penulis: '.$this->authorName : null">
        <x-slot:actions>
            <a href="{{ route('admin.articles.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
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
                        <span class="flex items-center border-r border-slate-300 bg-slate-50 px-3 text-sm text-slate-500">/berita/</span>
                        <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="block w-full rounded-r-md px-3 py-2 text-sm">
                    </div>
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="excerpt" class="block text-sm font-medium text-slate-700">Ringkasan</label>
                    <textarea wire:model="excerpt" id="excerpt" rows="2" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('excerpt') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="body" class="block text-sm font-medium text-slate-700">Isi artikel (HTML)</label>
                    <textarea wire:model="body" id="body" rows="18" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm"></textarea>
                    <p class="mt-1 text-xs text-slate-500">
                        Tag yang diizinkan: p, h2–h4, strong, em, u, s, ul, ol, li, blockquote, a, hr, table. Tag dan atribut lain dibuang otomatis saat disimpan.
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
                        <p class="mt-1 text-xs text-slate-500">Perubahan status memerlukan izin publikasi artikel.</p>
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
                    <label for="article_category_id" class="block text-sm font-medium text-slate-700">Kategori</label>
                    <select wire:model="article_category_id" id="article_category_id" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Pilih kategori…</option>
                        @foreach ($this->categoryOptions as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}{{ $option->isActive() ? '' : ' (nonaktif)' }}</option>
                        @endforeach
                    </select>
                    @if ($this->categoryOptions->isEmpty())
                        <p class="mt-1 text-xs text-slate-500">Belum ada kategori aktif. Tambahkan di <a href="{{ route('admin.articles.categories') }}" class="underline">Kategori Artikel</a>.</p>
                    @endif
                    @error('article_category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <fieldset>
                    <legend class="block text-sm font-medium text-slate-700">Tag</legend>
                    @if ($this->tagOptions->isNotEmpty())
                        <div class="mt-1 max-h-48 space-y-1 overflow-y-auto rounded-md border border-slate-200 p-2">
                            @foreach ($this->tagOptions as $tag)
                                <label class="flex items-center gap-2 text-sm text-slate-800" wire:key="tag-option-{{ $tag->id }}">
                                    <input wire:model="tagIds" type="checkbox" value="{{ $tag->id }}" class="rounded border-slate-300">
                                    {{ $tag->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @if ($this->canCreateTags)
                        <div class="mt-2 flex gap-2">
                            <input wire:model="newTag" wire:keydown.enter.prevent="addTag" type="text" maxlength="191" placeholder="Tag baru" aria-label="Tag baru" class="block w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                            <button type="button" wire:click="addTag" class="shrink-0 rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Tambah</button>
                        </div>
                    @endif
                    @error('newTag') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('tagIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('tagIds.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </fieldset>

                @include('livewire.admin.partials.media-field', ['property' => 'featured_media_id', 'label' => 'Gambar utama', 'media' => $this->featuredMedia])
            </div>
        </div>

        @include('livewire.admin.partials.seo-fields')

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.articles.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
        </div>
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
