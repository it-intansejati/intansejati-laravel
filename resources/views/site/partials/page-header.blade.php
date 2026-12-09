{{-- Expects: $title; optional $lead, $breadcrumbs (list<array{label: string, url?: string}>) --}}
{{-- Background: same building photo as the home hero (public/images/brand/hero-depan-*.jpg), under a white gradient so the text stays readable. --}}
<section class="relative isolate overflow-hidden border-b border-slate-200 bg-slate-50">
    <img src="{{ asset('images/brand/hero-depan-1920.jpg') }}"
         srcset="{{ asset('images/brand/hero-depan-960.jpg') }} 960w, {{ asset('images/brand/hero-depan-1920.jpg') }} 1920w"
         sizes="100vw" alt="" width="1920" height="1866"
         class="absolute inset-0 -z-10 h-full w-full object-cover object-[center_60%]">
    <div class="absolute inset-0 -z-10 bg-linear-to-r from-white/95 via-white/80 to-white/30" aria-hidden="true"></div>
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-3 text-sm text-slate-600">
                <ol class="flex flex-wrap gap-1">
                    <li><a href="{{ route('home') }}" class="hover:underline">Beranda</a></li>
                    @foreach ($breadcrumbs as $crumb)
                        <li aria-hidden="true">/</li>
                        <li>@isset($crumb['url'])<a href="{{ $crumb['url'] }}" class="hover:underline">{{ $crumb['label'] }}</a>@else<span aria-current="page">{{ $crumb['label'] }}</span>@endisset</li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">{{ $title }}</h1>
        @if (! empty($lead))
            <p class="mt-3 max-w-3xl whitespace-pre-line text-slate-700">{{ $lead }}</p>
        @endif
    </div>
</section>
