@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', [
        'title' => $category->name,
        'lead' => $category->description,
        'breadcrumbs' => array_values(array_filter([
            ['label' => 'Produk', 'url' => route('products.index')],
            $category->parent ? ['label' => $category->parent->name, 'url' => route('products.category', $category->parent->slug)] : null,
            ['label' => $category->name],
        ])),
    ])
    <div class="mx-auto max-w-6xl space-y-10 px-4 py-10 sm:px-6">
        @if ($children->isNotEmpty())
            <nav aria-label="Sub-kategori" class="flex flex-wrap gap-2">
                @foreach ($children as $child)
                    <a href="{{ route('products.category', $child->slug) }}" class="rounded-full border border-slate-300 px-3 py-1 text-sm text-slate-700 hover:bg-slate-50">{{ $child->name }}</a>
                @endforeach
            </nav>
        @endif
        @if ($products->isEmpty())
            <p class="text-slate-500">Belum ada produk di kategori ini.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    @include('site.partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div>{{ $products->links() }}</div>
        @endif
    </div>
@endsection
