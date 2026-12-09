{{-- Expects: $property (string), $label (string), $media (?App\Models\Media), $editable (bool, default true) --}}
@php($editable = $editable ?? true)
<div>
    <span class="block text-sm font-medium text-slate-700">{{ $label }}</span>
    <div class="mt-1 flex items-center gap-3 rounded-md border border-slate-200 p-2">
        @if ($media)
            <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" class="h-16 w-16 rounded bg-slate-100 object-cover">
            <div class="min-w-0 flex-1 text-xs text-slate-600">
                <p class="truncate font-medium text-slate-800">{{ $media->original_name }}</p>
                <p>{{ $media->width }}×{{ $media->height }} px</p>
                @if (blank($media->alt_text))
                    <p class="text-amber-700">Alt belum diisi di Media Library</p>
                @endif
            </div>
        @else
            <p class="flex-1 text-sm text-slate-500">Belum dipilih.</p>
        @endif
        @if ($editable)
            <div class="flex shrink-0 gap-2">
                <button type="button" wire:click="openMediaPicker('{{ $property }}')" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pilih</button>
                @if ($media)
                    <button type="button" wire:click="clearMedia('{{ $property }}')" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Lepas</button>
                @endif
            </div>
        @endif
    </div>
    @error($property) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
