@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', [
        'title' => $product->name,
        'lead' => $product->excerpt,
        'breadcrumbs' => [
            ['label' => 'Produk', 'url' => route('products.index')],
            ['label' => $category->name, 'url' => route('products.category', $category->slug)],
            ['label' => $product->name],
        ],
    ])
    @php
        $gallery = $product->images->filter(fn ($image) => $image->media !== null);
        $main = $gallery->firstWhere('is_featured', true) ?? $gallery->first();
    @endphp
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-2">
        <div class="space-y-4">
            @if ($main)
                @include('site.partials.image', ['media' => $main->media, 'alt' => $main->alt_text, 'class' => 'w-full rounded-xl object-cover', 'eager' => true])
            @elseif ($product->featuredMedia)
                @include('site.partials.image', ['media' => $product->featuredMedia, 'class' => 'w-full rounded-xl object-cover', 'eager' => true])
            @endif
            @if ($gallery->count() > 1)
                <ul class="grid grid-cols-3 gap-3 sm:grid-cols-4" role="list">
                    @foreach ($gallery as $image)
                        <li>
                            <figure>
                                @include('site.partials.image', ['media' => $image->media, 'alt' => $image->alt_text, 'class' => 'aspect-square w-full rounded-md object-cover'])
                                @if ($image->caption) <figcaption class="mt-1 text-xs text-slate-500">{{ $image->caption }}</figcaption> @endif
                            </figure>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="space-y-8">
            @include('site.partials.rich-text', ['html' => $product->description])

            @if ($product->specifications->isNotEmpty())
                <section aria-labelledby="spesifikasi">
                    <h2 id="spesifikasi" class="text-lg font-semibold text-slate-900">Spesifikasi</h2>
                    <dl class="mt-3 divide-y divide-slate-200 rounded-xl border border-slate-200 text-sm">
                        @foreach ($product->specifications as $specification)
                            <div class="grid grid-cols-3 gap-4 px-4 py-2.5">
                                <dt class="text-slate-500">{{ $specification->label }}</dt>
                                <dd class="col-span-2 text-slate-900">{{ $specification->value }} {{ $specification->unit }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if ($product->sku)
                <p class="text-sm text-slate-500">SKU: {{ $product->sku }}</p>
            @endif

            @if (Route::has('rfq.create'))
                <a href="{{ route('rfq.create', ['produk' => $product->slug]) }}" class="inline-block rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Minta penawaran produk ini</a>
            @endif
        </div>
    </div>
@endsection
