@extends('layouts.site')

@section('content')
    {{-- Hero photo: resources/img/Bahan web/picture/depan_01.jpg, resized into public/images/brand. The photo is pale, so text sits on a white gradient. --}}
    {{--
        Full-screen hero with parallax + sticky mask: the photo layer is taller than the section and is moved
        by resources/js/site-ui.js (initParallax) while the white frame bars at the top and bottom stay put,
        so the photo appears to slide behind the frame. Without JS or with reduced motion the photo is static.
        Height = viewport minus the sticky header (h-20, plus the "☰ Menu" bar below lg).
    --}}
    <section data-parallax class="hero-parallax relative isolate flex min-h-[calc(100svh-7.4rem)] items-center overflow-hidden bg-slate-100 lg:min-h-[calc(100svh-5rem)]">
        <div data-parallax-layer class="hero-parallax__layer absolute inset-x-0 -z-20" aria-hidden="true">
            <img src="{{ asset('images/brand/hero-wide-1920.jpg') }}"
                 srcset="{{ asset('images/brand/hero-wide-1024.jpg') }} 1024w, {{ asset('images/brand/hero-wide-1920.jpg') }} 1920w"
                 sizes="100vw" alt="" width="1920" height="1125" fetchpriority="high" decoding="async"
                 class="h-full w-full object-cover object-[60%_center]">
            {{--
                Background video (resources/img/ISKCPweb.mp4 → public/videos/hero-iskcp.mp4, 51 MB). The src is set by
                site-ui.js (initHeroVideo) only from data-min-width up, without Save-Data or reduced motion; it fades in
                over the photo once it plays and pauses while the hero is off screen. Otherwise the photo above stays.
            --}}
            <video data-hero-video data-src="{{ asset('videos/hero-iskcp.mp4') }}" data-min-width="768"
                   muted loop playsinline preload="none" disablepictureinpicture tabindex="-1"
                   class="hero-video absolute inset-0 h-full w-full object-cover"></video>
        </div>
        <div class="absolute inset-0 -z-10 bg-linear-to-r from-white/100 via-white/50 to-white/10" aria-hidden="true"></div>
        <span class="hero-parallax__mask hero-parallax__mask--top" aria-hidden="true"></span>
        <span class="hero-parallax__mask hero-parallax__mask--bottom" aria-hidden="true"></span>

        <div class="relative mx-auto w-full max-w-6xl px-4 py-20 sm:px-6">
            <h1 class="max-w-3xl text-4xl font-semibold tracking-tight text-blue-950 sm:text-5xl">
                {{--
                    Hand-drawn brush underline: absolutely positioned, so the heading's layout is unchanged.
                    Sized in em, so it scales with the heading; the stroke stays ~7px (non-scaling-stroke).
                --}}
                <span class="relative inline-block">
                    {{ $siteName }}
                    {{-- <span class="pointer-events-none absolute inset-x-0 top-full -mt-[0.02em] h-[0.50em] text-brand-red" aria-hidden="true">
                        <span class="absolute -left-[0.28em] top-[0.30em] h-[0.16em] w-[0.16em] rounded-full bg-current"></span>
                        <svg class="h-full w-full overflow-visible" viewBox="0 0 300 20" preserveAspectRatio="none" fill="none">
                            <path d="M3 13 C 45 7, 95 4, 150 8 S 245 15, 297 7" stroke="currentColor" stroke-width="7" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
                        </svg>
                    </span> --}}
                </span>
            </h1>
            @if ($tagline)
                <p class="mt-3 max-w-2xl text-lg text-slate-700">{{ $tagline }}</p>
            @endif
            {{-- <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('products.index') }}" class="rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Lihat produk</a>
                @if (Route::has('rfq.create'))
                    <a href="{{ route('rfq.create') }}" class="rounded-md border border-slate-900/30 bg-white/70 px-5 py-2.5 text-sm font-semibold text-slate-900 hover:bg-white">Minta penawaran</a>
                @endif
            </div> --}}
        </div>
    </section>

    @include('site.partials.service-advantages')

    @if ($sections->isNotEmpty())
        {{--
            Full-width fixed background (resources/img/Bahan web/Gabungan/mesin1.png → public/images/brand/manufaktur-mesin-*.jpg).
            Desktop (fine pointer): CSS background-attachment: fixed on the section itself (app.css → .fixed-bg).
            Touch devices, where fixed backgrounds are unsupported or janky: the <img> layer below is shown instead and
            moved by site-ui.js → initParallax (data-parallax). Only the background stays put; the content scrolls normally.
        --}}
        <section data-parallax class="fixed-bg relative isolate overflow-hidden bg-slate-800" aria-labelledby="manufaktur">
            <div data-parallax-layer class="fixed-bg__layer absolute inset-x-0 -z-20" aria-hidden="true">
                <img src="{{ asset('images/brand/manufaktur-mesin-960.jpg') }}"
                     srcset="{{ asset('images/brand/manufaktur-mesin-960.jpg') }} 960w, {{ asset('images/brand/manufaktur-mesin-1536.jpg') }} 1536w"
                     sizes="100vw" alt="" width="1536" height="1024" loading="lazy" decoding="async"
                     class="h-full w-full object-cover object-center">
            </div>
            <div class="absolute inset-0 -z-10 bg-slate-950/65" aria-hidden="true"></div>

            <div class="mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-20">
                {{-- Heading style as Keunggulan / Partner Kami; a light blue instead of navy so it reads on the dark overlay. --}}
                <div class="mx-auto max-w-3xl text-center">
                    <span class="mx-auto block h-1 w-12 rounded-full bg-brand-red" aria-hidden="true"></span>
                    <h2 id="manufaktur" class="mt-4 text-2xl font-semibold tracking-tight text-indigo-200 sm:text-3xl">Manufaktur</h2>
                </div>
                {{-- Same 2 / 4 columns as before; an incomplete last row is centred. data-tilt: mouse 3D tilt (site-ui.js → initCardTilt). --}}
                <ul data-reveal-group class="mt-10 flex flex-wrap justify-center gap-6">
                    @foreach ($sections as $section)
                        <li data-reveal class="flex w-full sm:w-[calc(50%-0.75rem)] lg:w-[calc((100%-4.5rem)/4)]">
                            <a href="{{ route('manufacturing.show', $section->slug) }}" data-tilt class="group block w-full overflow-hidden rounded-xl border border-slate-200 bg-white text-center transition duration-200 ease-out hover:border-slate-400 hover:shadow-xl motion-safe:hover:-translate-y-1">
                                @include('site.partials.image', ['media' => $section->featuredMedia, 'class' => 'aspect-[4/3] w-full object-cover', 'depth' => 'back'])
                                <p data-tilt-depth="front" class="p-4 font-semibold text-slate-900">{{ $section->title }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @include('site.partials.partners')

    @if ($articles->isNotEmpty())
        <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20" aria-labelledby="berita-terbaru">
            <div class="mx-auto max-w-3xl text-center">
                <span class="mx-auto block h-1 w-12 rounded-full bg-brand-red" aria-hidden="true"></span>
                <h2 id="berita-terbaru" class="mt-4 text-2xl font-semibold tracking-tight text-brand-navy sm:text-3xl">Berita terbaru</h2>
            </div>
            <ul data-reveal-group class="mt-10 flex flex-wrap justify-center gap-6 text-center">
                @foreach ($articles as $article)
                    <li data-reveal class="flex w-full md:w-[calc((100%-3rem)/3)] [&>a]:w-full">
                        @include('site.partials.article-card', ['article' => $article])
                    </li>
                @endforeach
            </ul>
            <div class="mt-8 text-center">
                <a href="{{ route('news.index') }}" class="text-sm font-semibold text-brand-navy transition-colors hover:text-brand-red">Semua berita →</a>
            </div>
        </section>
    @endif
@endsection
