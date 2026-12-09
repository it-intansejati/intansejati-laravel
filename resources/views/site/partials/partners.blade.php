{{--
    "Partner Kami" (home page), edited in Admin → Partner Kami (App\Services\HomePartners, D127).
    Expects $partners: array{heading: string, subheading: string, logos: list<array{name: string, media: Media}>}.
    resources/js/site-ui.js (initLogoMarquee) turns the logo list into a self-running strip that can also be
    dragged left/right; the edges fade into the section background. Without JS the logos sit in a centred, wrapped row.
--}}
@if ($partners['logos'] !== [])
<section class="bg-white" aria-labelledby="partner-kami">
    <div class="mx-auto max-w-6xl px-4 pt-16 sm:px-6 sm:pt-20">
        <div class="mx-auto max-w-3xl text-center">
            <span class="mx-auto block h-1 w-12 rounded-full bg-brand-red" aria-hidden="true"></span>
            <h2 id="partner-kami" class="mt-4 text-2xl font-semibold tracking-tight text-brand-navy sm:text-3xl">{{ $partners['heading'] }}</h2>
            @if ($partners['subheading'] !== '')
                <p class="mt-4 text-base text-slate-600 sm:text-lg">{{ $partners['subheading'] }}</p>
            @endif
        </div>
    </div>

    <div data-marquee data-reveal class="logo-marquee mt-10 pb-16 sm:mt-12 sm:pb-20">
        <ul data-marquee-track class="logo-marquee__track" aria-label="Logo partner">
            @foreach ($partners['logos'] as $logo)
                <li class="logo-marquee__item">
                    <img src="{{ $logo['media']->publicUrl() }}"
                         alt="{{ $logo['name'] !== '' ? $logo['name'] : ($logo['media']->alt_text ?? '') }}"
                         @if ($logo['media']->width && $logo['media']->height) width="{{ $logo['media']->width }}" height="{{ $logo['media']->height }}" @endif
                         draggable="false" decoding="async"
                         class="h-12 w-auto max-w-[9rem] object-contain sm:h-16 sm:max-w-[11rem]">
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
