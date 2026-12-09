@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', [
        'title' => $section->title,
        'lead' => $section->description,
        'breadcrumbs' => [['label' => 'Manufaktur', 'url' => route('manufacturing.index')], ['label' => $section->title]],
    ])
    <div class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:px-6">
        @forelse ($section->items as $item)
            <section id="{{ $item->slug }}" class="grid gap-6 lg:grid-cols-2" aria-labelledby="item-{{ $item->id }}">
                <div>
                    <h2 id="item-{{ $item->id }}" class="text-xl font-semibold text-slate-900">{{ $item->title }}</h2>
                    <div class="mt-3">@include('site.partials.rich-text', ['html' => $item->description])</div>
                </div>
                @if ($item->media->isNotEmpty())
                    <ul class="grid grid-cols-2 gap-3" role="list">
                        @foreach ($item->media as $media)
                            <li>
                                <figure>
                                    @include('site.partials.image', ['media' => $media, 'class' => 'aspect-[4/3] w-full rounded-md object-cover'])
                                    @if ($media->pivot->caption) <figcaption class="mt-1 text-xs text-slate-500">{{ $media->pivot->caption }}</figcaption> @endif
                                </figure>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @empty
            <p class="text-slate-500">Detail section ini belum tersedia.</p>
        @endforelse
    </div>
@endsection
