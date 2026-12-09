@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', ['title' => 'Produk', 'breadcrumbs' => [['label' => 'Produk']]])
    <div class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:px-6">
        @if ($categories->isNotEmpty())
            <section aria-labelledby="kategori">
                <h2 id="kategori" class="text-xl font-semibold text-slate-900">Kategori</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($categories as $category)
                        <a href="{{ route('products.category', $category->slug) }}" class="group block overflow-hidden rounded-xl border border-slate-200 hover:border-slate-400">
                            @include('site.partials.image', ['media' => $category->featuredMedia, 'class' => 'aspect-[4/3] w-full object-cover'])
                            <div class="p-4">
                                <p class="font-semibold text-slate-900 group-hover:underline">{{ $category->name }}</p>
                                @if ($category->children->isNotEmpty())
                                    <p class="mt-1 text-xs text-slate-500">{{ $category->children->pluck('name')->join(', ') }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <section aria-labelledby="semua-produk">
            <h2 id="semua-produk" class="text-xl font-semibold text-slate-900">Semua produk</h2>
            @if ($products->isEmpty())
                <p class="mt-4 text-slate-500">Belum ada produk yang ditampilkan.</p>
            @else
                <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($products as $product)
                        @include('site.partials.product-card', ['product' => $product])
                    @endforeach
                </div>
                <div class="mt-8">{{ $products->links() }}</div>
            @endif
        </section>
    </div>
@endsection
