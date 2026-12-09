{{--
    "Keunggulan Layanan" (home page), edited in Admin → Card Unggulan (App\Services\HomeAdvantages, D126).
    Expects $advantages: array{heading: string, subheading: string, cards: list<array{title: string, text: string, media: ?Media}>}.
    Layout: centred heading, equal-height cards (1 / 2 / 3 per row), the last row centred.
    A card without an image shows one of the built-in icons.
--}}
@php
    $fallbackIcons = [
        '<path d="M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1"/><circle cx="9" cy="7" r="4"/><path d="M22 19v-1a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 0 1 8.91 14"/>',
        '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/>',
    ];
@endphp

@if ($advantages['cards'] !== [])
<section class="bg-white" aria-labelledby="keunggulan-layanan">
    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
        <div class="mx-auto max-w-3xl text-center">
            <span class="mx-auto block h-1 w-12 rounded-full bg-brand-red" aria-hidden="true"></span>
            <h2 id="keunggulan-layanan" class="mt-4 text-2xl font-semibold tracking-tight text-brand-navy sm:text-3xl">{{ $advantages['heading'] }}</h2>
            @if ($advantages['subheading'] !== '')
                <p class="mt-4 text-base text-slate-600 sm:text-lg">{{ $advantages['subheading'] }}</p>
            @endif
        </div>

        {{-- data-parallax-cards: scroll-linked float (site-ui.js → initCardParallax) via the CSS `translate` property on each <li>. --}}
        <ul data-reveal-group data-parallax-cards class="relative mt-12 flex flex-wrap justify-center gap-6">
            @foreach ($advantages['cards'] as $card)
                <li data-reveal class="flex w-full md:w-[calc(50%-0.75rem)] lg:w-[calc((100%-3rem)/3)]">
                    {{-- data-tilt: mouse 3D tilt (site-ui.js → initCardTilt); data-tilt-depth marks the parallax layers. --}}
                    <article data-tilt class="group flex w-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition duration-300 ease-out hover:-translate-y-1 hover:border-brand-navy/30 hover:shadow-lg">
                        @if ($card['media'])
                            <div class="h-44 overflow-hidden bg-slate-100">
                                <img data-tilt-depth="back" src="{{ $card['media']->publicUrl() }}" alt="{{ $card['media']->alt_text ?? '' }}" loading="lazy"
                                     @if ($card['media']->width && $card['media']->height) width="{{ $card['media']->width }}" height="{{ $card['media']->height }}" @endif
                                     class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-105">
                            </div>
                        @else
                            <div class="relative flex h-44 items-center justify-center overflow-hidden bg-linear-to-br from-brand-navy to-[#4a4ab0]">
                                <span data-tilt-depth="back" class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-white/10" aria-hidden="true"></span>
                                <span data-tilt-depth="back" class="absolute -bottom-8 -left-4 h-20 w-20 rounded-full bg-brand-red/30" aria-hidden="true"></span>
                                <span data-tilt-depth="front" class="relative flex h-16 w-16 items-center justify-center rounded-full bg-white text-brand-navy shadow-md ring-4 ring-white/20 transition duration-300 ease-out group-hover:scale-110">
                                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $fallbackIcons[$loop->index % count($fallbackIcons)] !!}</svg>
                                </span>
                            </div>
                        @endif
                        <div class="flex flex-1 flex-col p-6">
                            <h3 data-tilt-depth="front" class="text-lg font-semibold text-slate-900">
                                <span class="text-brand-red">{{ $loop->iteration }}.</span> {{ $card['title'] }}
                            </h3>
                            <p data-tilt-depth="mid" class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $card['text'] }}</p>
                        </div>
                    </article>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
