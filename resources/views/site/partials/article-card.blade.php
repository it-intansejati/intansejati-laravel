{{-- Expects: $article --}}
<a href="{{ route('news.show', $article->slug) }}" data-tilt class="group block overflow-hidden rounded-xl border border-slate-200 bg-white transition duration-200 ease-out hover:border-slate-400 hover:shadow-lg motion-safe:hover:-translate-y-1">
    @include('site.partials.image', ['media' => $article->featuredMedia, 'class' => 'aspect-[16/9] w-full object-cover', 'depth' => 'back'])
    <div class="p-4">
        <p data-tilt-depth="mid" class="text-xs text-slate-500">{{ $article->published_at?->timezone(config('app.business_timezone'))->translatedFormat('d F Y') }}</p>
        <h3 data-tilt-depth="front" class="mt-1 font-semibold text-slate-900">{{ $article->title }}</h3>
        @if ($article->excerpt)
            <p data-tilt-depth="mid" class="mt-1 line-clamp-3 text-sm text-slate-600">{{ $article->excerpt }}</p>
        @endif
    </div>
</a>
