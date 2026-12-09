@if ($pickingMediaFor)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="media-picker-title"
         x-data x-on:keydown.escape.window="$wire.closeMediaPicker()">
        <div class="max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-t-xl bg-white p-4 sm:rounded-xl sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 id="media-picker-title" class="text-base font-semibold text-slate-900">Pilih gambar dari Media Library</h3>
                <button type="button" wire:click="closeMediaPicker" class="rounded p-1 text-slate-500 hover:text-slate-800" aria-label="Tutup">✕</button>
            </div>
            <input wire:model.live.debounce.300ms="mediaSearch" type="search" placeholder="Cari nama file atau alt"
                   class="mt-3 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            @if ($this->mediaResults->isEmpty())
                <p class="mt-6 text-center text-sm text-slate-500">
                    Tidak ada gambar. Unggah terlebih dahulu di
                    @if (Route::has('admin.media.index'))
                        <a href="{{ route('admin.media.index') }}" class="underline" target="_blank" rel="noopener">Media Library</a>.
                    @else
                        Media Library.
                    @endif
                </p>
            @else
                <ul class="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4 md:grid-cols-6" role="list">
                    @foreach ($this->mediaResults as $option)
                        <li wire:key="pick-{{ $option->id }}">
                            <button type="button" wire:click="pickMedia({{ $option->id }})" class="block w-full overflow-hidden rounded-md border border-slate-200 hover:ring-2 hover:ring-slate-400"
                                    title="{{ $option->original_name }}">
                                <img src="{{ $option->publicUrl() }}" alt="{{ $option->alt_text ?? $option->original_name }}" loading="lazy" class="aspect-square w-full bg-slate-100 object-cover">
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif
