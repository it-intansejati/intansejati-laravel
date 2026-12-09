<div class="space-y-5">
    <x-admin.page-header title="Media" description="Perpustakaan gambar publik. Format JPG, PNG, WebP; maksimal 5 MB per file." />

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    @can('create', \App\Models\Media::class)
        <form wire:submit="saveUploads" class="rounded-xl border border-dashed border-slate-300 bg-white p-4 sm:p-5">
            <label for="uploads" class="block text-sm font-medium text-slate-700">Unggah gambar (maksimal {{ \App\Livewire\Admin\Media\Index::MAX_FILES_PER_UPLOAD }} file sekaligus)</label>
            <div class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center">
                <input wire:model="uploads" id="uploads" type="file" multiple accept="image/jpeg,image/png,image/webp"
                       class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200">
                <button type="submit" class="shrink-0 rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:opacity-60"
                        wire:loading.attr="disabled" wire:target="uploads,saveUploads">
                    <span wire:loading.remove wire:target="saveUploads">Unggah</span>
                    <span wire:loading wire:target="saveUploads">Mengunggah…</span>
                </button>
            </div>
            <p wire:loading wire:target="uploads" class="mt-2 text-xs text-slate-500">Menyiapkan file…</p>
            @error('uploads') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            @foreach ($errors->get('uploads.*') as $messages)
                <p class="mt-1 text-sm text-red-600">{{ $messages[0] }}</p>
            @endforeach
        </form>
    @endcan

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nama file, alt, atau caption"
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Jenis</span>
            <select wire:model.live="type" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                <option value="image/jpeg">JPG</option>
                <option value="image/png">PNG</option>
                <option value="image/webp">WebP</option>
            </select>
        </label>
    </div>

    @if ($this->editing)
        <section class="rounded-xl border border-slate-300 bg-white p-4 sm:p-5" aria-labelledby="edit-media-title">
            <div class="flex flex-col gap-4 md:flex-row">
                <img src="{{ $this->editing->publicUrl() }}" alt="" class="h-40 w-full rounded-md bg-slate-100 object-contain md:w-56">
                <div class="min-w-0 flex-1 space-y-3">
                    <h3 id="edit-media-title" class="truncate text-sm font-semibold text-slate-900">{{ $this->editing->original_name }}</h3>
                    <p class="text-xs text-slate-500">
                        {{ $this->editing->width }}×{{ $this->editing->height }} px · {{ number_format($this->editing->size_bytes / 1024, 0) }} KB · {{ $this->editing->mime_type }}
                    </p>
                    <div class="text-xs text-slate-600">
                        <span class="font-medium">Dipakai di:</span>
                        @forelse ($this->editingUsages as $label => $count)
                            <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5">{{ $label }} ({{ $count }})</span>
                        @empty
                            <span class="ml-1">belum dipakai</span>
                        @endforelse
                    </div>
                    @can('update', $this->editing)
                        <form wire:submit="saveDetails" class="space-y-3">
                            <div>
                                <label for="alt_text" class="block text-sm font-medium text-slate-700">Teks alternatif (alt)</label>
                                <input wire:model="alt_text" id="alt_text" type="text" maxlength="255" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                                       placeholder="Deskripsikan isi gambar untuk pembaca layar">
                                @error('alt_text') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="caption" class="block text-sm font-medium text-slate-700">Caption</label>
                                <input wire:model="caption" id="caption" type="text" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @error('caption') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="cancelEdit" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">Tutup</button>
                                <button type="submit" class="rounded-md bg-slate-900 px-3 py-1.5 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button>
                            </div>
                        </form>
                    @else
                        <button type="button" wire:click="cancelEdit" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-700 hover:bg-slate-50">Tutup</button>
                    @endcan
                </div>
            </div>
        </section>
    @endif

    @if ($this->items->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
            Belum ada media{{ $search !== '' || $type !== '' ? ' yang cocok dengan filter' : '' }}.
        </div>
    @else
        <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6" role="list">
            @foreach ($this->items as $media)
                <li wire:key="media-{{ $media->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <button type="button" wire:click="edit({{ $media->id }})" class="block w-full" aria-label="Detail {{ $media->original_name }}">
                        <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" loading="lazy" class="aspect-square w-full bg-slate-100 object-cover">
                    </button>
                    <div class="space-y-1 p-2">
                        <p class="truncate text-xs font-medium text-slate-800" title="{{ $media->original_name }}">{{ $media->original_name }}</p>
                        <p class="text-[11px] text-slate-500">{{ $media->width }}×{{ $media->height }} · {{ number_format($media->size_bytes / 1024, 0) }} KB</p>
                        @if (blank($media->alt_text))
                            <p class="text-[11px] text-amber-700">Alt belum diisi</p>
                        @endif
                        @can('delete', $media)
                            <button type="button" wire:click="delete({{ $media->id }})" wire:confirm="Hapus {{ $media->original_name }}? File akan dihapus permanen."
                                    class="text-[11px] text-red-700 hover:underline">Hapus</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>
        <div>{{ $this->items->links() }}</div>
    @endif
</div>
