@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', ['title' => 'Galeri', 'breadcrumbs' => [['label' => 'Galeri']]])
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        @if ($galleries->isEmpty())
            <p class="text-slate-500">Belum ada galeri.</p>
        @else
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleries as $gallery)
                    <a href="{{ route('gallery.show', $gallery->slug) }}" class="group block overflow-hidden rounded-xl border border-slate-200 hover:border-slate-400">
                        @include('site.partials.image', ['media' => $gallery->coverMedia, 'class' => 'aspect-[4/3] w-full object-cover'])
                        <div class="p-4">
                            <p class="font-semibold text-slate-900 group-hover:underline">{{ $gallery->title }}</p>
                            <p class="text-xs text-slate-500">{{ $gallery->items_count }} foto</p>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-8">{{ $galleries->links() }}</div>
        @endif
    </div>
@endsection
