@props(['type' => 'success', 'message' => null])

@if ($message)
    <div {{ $attributes->class([
        'rounded-md px-4 py-3 text-sm',
        'bg-emerald-50 text-emerald-800 border border-emerald-200' => $type === 'success',
        'bg-red-50 text-red-800 border border-red-200' => $type === 'error',
        'bg-amber-50 text-amber-800 border border-amber-200' => $type === 'warning',
    ]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
        {{ $message }}
    </div>
@endif
