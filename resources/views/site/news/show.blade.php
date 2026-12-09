@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', [
        'title' => $article->title,
        'lead' => $article->excerpt,
        'breadcrumbs' => [['label' => 'Berita', 'url' => route('news.index')], ['label' => $article->category->name, 'url' => route('news.index', ['kategori' => $article->category->slug])]],
    ])
    <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <p class="text-sm text-slate-500">
            <time datetime="{{ $article->published_at?->toIso8601String() }}">{{ $article->published_at?->timezone(config('app.business_timezone'))->translatedFormat('d F Y') }}</time>
            @if ($article->author) · {{ $article->author->name }} @endif
        </p>
        @if ($article->featuredMedia)
            @include('site.partials.image', ['media' => $article->featuredMedia, 'class' => 'my-6 w-full rounded-xl object-cover', 'eager' => true])
        @endif
        <div class="mt-6">@include('site.partials.rich-text', ['html' => $article->body])</div>
        @if ($article->tags->isNotEmpty())
            <ul class="mt-8 flex flex-wrap gap-2" aria-label="Tag" role="list">
                @foreach ($article->tags as $tag)
                    <li class="rounded-full bg-slate-100 px-3 py-1 text-xs text-slate-700">{{ $tag->name }}</li>
                @endforeach
            </ul>
        @endif
    </article>
    @if ($related->isNotEmpty())
        <section class="border-t border-slate-200 bg-slate-50" aria-labelledby="berita-terkait">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
                <h2 id="berita-terkait" class="text-xl font-semibold text-slate-900">Berita terkait</h2>
                <div class="mt-4 grid gap-6 md:grid-cols-3">
                    @foreach ($related as $item)
                        @include('site.partials.article-card', ['article' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
