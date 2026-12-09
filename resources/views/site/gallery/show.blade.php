@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', ['title' => $gallery->title, 'lead' => $gallery->description, 'breadcrumbs' => [['label' => 'Galeri', 'url' => route('gallery.index')], ['label' => $gallery->title]]])
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach ($gallery->items->filter(fn ($item) => $item->media !== null) as $item)
                <li>
                    <figure>
                        <a href="{{ $item->media->publicUrl() }}" target="_blank" rel="noopener">
                            @include('site.partials.image', ['media' => $item->media, 'alt' => $item->alt_text, 'class' => 'aspect-[4/3] w-full rounded-md object-cover'])
                        </a>
                        @if ($item->caption) <figcaption class="mt-1 text-sm text-slate-600">{{ $item->caption }}</figcaption> @endif
                    </figure>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
