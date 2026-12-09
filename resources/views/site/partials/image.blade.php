{{-- Expects: $media (?App\Models\Media); optional $alt (override), $class, $eager (bool), $depth (data-tilt-depth layer inside a [data-tilt] card) --}}
@if ($media)
    <img src="{{ $media->publicUrl() }}" alt="{{ ($alt ?? null) ?: ($media->alt_text ?? '') }}"
         @if ($media->width && $media->height) width="{{ $media->width }}" height="{{ $media->height }}" @endif
         loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" decoding="async" class="{{ $class ?? '' }}"
         @isset($depth) data-tilt-depth="{{ $depth }}" @endisset>
@else
    <div class="{{ $class ?? '' }} flex items-center justify-center bg-slate-100 text-xs text-slate-400" aria-hidden="true"></div>
@endif
