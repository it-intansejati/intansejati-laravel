@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', ['title' => $page->title, 'lead' => $page->excerpt, 'breadcrumbs' => [['label' => $page->title]]])
    <article class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        @if ($page->featuredMedia)
            @include('site.partials.image', ['media' => $page->featuredMedia, 'class' => 'mb-8 w-full rounded-xl object-cover', 'eager' => true])
        @endif
        @include('site.partials.rich-text', ['html' => $page->body])
    </article>
@endsection
