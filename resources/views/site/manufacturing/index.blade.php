@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', ['title' => 'Manufaktur', 'breadcrumbs' => [['label' => 'Manufaktur']]])
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @if ($sections->isEmpty())
            <p class="text-slate-500">Informasi manufaktur belum tersedia.</p>
        @else
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($sections as $section)
                    <a href="{{ route('manufacturing.show', $section->slug) }}" class="group block overflow-hidden rounded-xl border border-slate-200 hover:border-slate-400">
                        @include('site.partials.image', ['media' => $section->featuredMedia, 'class' => 'aspect-[16/9] w-full object-cover'])
                        <div class="p-5">
                            <h2 class="text-lg font-semibold text-slate-900 group-hover:underline">{{ $section->title }}</h2>
                            @if ($section->description)
                                <p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ $section->description }}</p>
                            @endif
                            @if ($section->items->isNotEmpty())
                                <p class="mt-3 text-xs text-slate-500">{{ $section->items->pluck('title')->join(' · ') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
