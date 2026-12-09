{{-- Expects: $product (with published categories loaded) --}}
@php($url = \App\Support\PublicUrl::product($product))
@if ($url)
    <a href="{{ $url }}" class="group block overflow-hidden rounded-xl border border-slate-200 bg-white hover:border-slate-400">
        @include('site.partials.image', ['media' => $product->featuredMedia, 'class' => 'aspect-[4/3] w-full object-cover'])
        <div class="p-4">
            <h3 class="font-semibold text-slate-900 group-hover:underline">{{ $product->name }}</h3>
            @if ($product->excerpt)
                <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $product->excerpt }}</p>
            @endif
        </div>
    </a>
@endif
