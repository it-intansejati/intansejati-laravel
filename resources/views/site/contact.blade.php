@extends('layouts.site')

@section('content')
    @include('site.partials.page-header', ['title' => 'Kontak', 'breadcrumbs' => [['label' => 'Kontak']]])
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-2">
        <section aria-labelledby="info-kontak" class="space-y-3 text-slate-700">
            <h2 id="info-kontak" class="text-lg font-semibold text-slate-900">{{ $company['company_legal_name'] ?: $siteName }}</h2>
            @if ($company['company_address'])
                <p class="whitespace-pre-line">{{ $company['company_address'] }}</p>
            @endif
            @if ($company['company_phone'])
                <p>Telepon: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $company['company_phone']) }}" class="hover:underline">{{ $company['company_phone'] }}</a></p>
            @endif
            @if ($company['company_whatsapp'])
                <p>WhatsApp: <a href="https://wa.me/{{ preg_replace('/\D/', '', $company['company_whatsapp']) }}" target="_blank" rel="noopener noreferrer" class="hover:underline">{{ $company['company_whatsapp'] }}</a></p>
            @endif
            @if ($company['company_email'])
                <p>Email: <a href="mailto:{{ $company['company_email'] }}" class="hover:underline">{{ $company['company_email'] }}</a></p>
            @endif
            @if ($company['company_business_hours'])
                <p class="whitespace-pre-line">{{ $company['company_business_hours'] }}</p>
            @endif
            @if ($company['company_map_url'])
                <p><a href="{{ $company['company_map_url'] }}" target="_blank" rel="noopener noreferrer" class="underline">Lihat peta</a></p>
            @endif
            @if (! $company['company_address'] && ! $company['company_phone'] && ! $company['company_email'])
                <p class="text-slate-500">Informasi kontak akan segera tersedia.</p>
            @endif
        </section>
        <section aria-labelledby="form-kontak">
            <livewire:site.contact-form />
        </section>
    </div>
@endsection
