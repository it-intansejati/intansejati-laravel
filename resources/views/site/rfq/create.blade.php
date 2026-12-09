@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', [
        'title' => 'Permintaan Penawaran (RFQ)',
        'lead' => 'Sampaikan kebutuhan Anda. Tim kami akan meninjau permintaan dan menghubungi Anda.',
        'breadcrumbs' => [['label' => 'Permintaan Penawaran']],
    ])
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <livewire:site.rfq-form :product-slug="request()->query('produk')" />
    </div>
@endsection
