@extends('layouts.site')

@section('content')
    @php
        $breadcrumbs = $activeCategory
            ? [['label' => 'Berita', 'url' => route('news.index')], ['label' => $activeCategory->name]]
            : [['label' => 'Berita']];
    @endphp
    @include('site.partials.page-header', ['title' => $activeCategory?->name ?? 'Berita', 'lead' => $activeCategory?->description, 'breadcrumbs' => $breadcrumbs])
    <div class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-6">
        @if ($categories->count() > 1)
            <nav aria-label="Kategori berita" class="flex flex-wrap gap-2">
                <a href="{{ route('news.index') }}" @class(['rounded-full border px-3 py-1 text-sm', 'border-slate-900 bg-slate-900 text-white' => ! $activeCategory, 'border-slate-300 text-slate-700 hover:bg-slate-50' => $activeCategory])>Semua</a>
                @foreach ($categories as $category)
                    <a href="{{ route('news.index', ['kategori' => $category->slug]) }}" @class(['rounded-full border px-3 py-1 text-sm', 'border-slate-900 bg-slate-900 text-white' => $activeCategory?->is($category), 'border-slate-300 text-slate-700 hover:bg-slate-50' => ! $activeCategory?->is($category)])>{{ $category->name }}</a>
                @endforeach
            </nav>
        @endif
        @if ($articles->isEmpty())
            <p class="text-slate-500">Belum ada berita.</p>
        @else
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($articles as $article)
                    @include('site.partials.article-card', ['article' => $article])
                @endforeach
            </div>
            <div>{{ $articles->links() }}</div>
        @endif
    </div>
@endsection
