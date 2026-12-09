{{-- Public website layout. Expects $seo (App\Support\SeoData); $siteName, $site, $headerMenu, $footerMenu come from the view composer. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->title }}</title>
    <x-favicons />
    @if ($seo->description)
        <meta name="description" content="{{ $seo->description }}">
    @endif
    <meta name="robots" content="{{ $seo->robots }}">
    <link rel="canonical" href="{{ $seo->canonical }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:type" content="{{ $seo->ogType }}">
    <meta property="og:title" content="{{ $seo->ogTitle }}">
    @if ($seo->ogDescription)
        <meta property="og:description" content="{{ $seo->ogDescription }}">
    @endif
    <meta property="og:url" content="{{ $seo->canonical }}">
    @if ($seo->ogImage)
        <meta property="og:image" content="{{ $seo->ogImage }}">
    @endif
    @if (! empty($site['seo_google_site_verification']))
        <meta name="google-site-verification" content="{{ $site['seo_google_site_verification'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-slate-800 antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2 focus:shadow">Lewati ke konten</a>

    {{-- Menus use native <details> so they work without JavaScript; resources/js/site-ui.js adds one-open-at-a-time, outside click/Escape and animations. --}}
    <header data-site-header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-20 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="shrink-0">
                <img src="{{ asset('images/brand/logo-isk.png') }}" alt="{{ $siteName }}" width="640" height="99" class="h-8 w-auto sm:h-10">
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                @foreach ($headerMenu as $item)
                    @if ($item['children'] === [])
                        <a href="{{ $item['url'] }}" target="{{ $item['target'] }}" @if ($item['target'] === '_blank') rel="noopener noreferrer" @endif
                           @class(['rounded-md px-3 py-2 text-sm', 'font-semibold text-slate-900' => $item['active'], 'text-slate-600 hover:text-slate-900' => ! $item['active']])
                           @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                    @else
                        <details data-dropdown name="menu-utama" class="group relative">
                            <summary @class(['cursor-pointer list-none rounded-md px-3 py-2 text-sm', 'font-semibold text-slate-900' => $item['active'], 'text-slate-600 hover:text-slate-900' => ! $item['active']])>{{ $item['label'] }} <span class="dropdown-caret" aria-hidden="true">▾</span></summary>
                            <div class="dropdown-panel absolute left-0 mt-1 w-56 rounded-md border border-slate-200 bg-white py-1 shadow-lg">
                                <a href="{{ $item['url'] }}" target="{{ $item['target'] }}" @if ($item['target'] === '_blank') rel="noopener noreferrer" @endif class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $item['label'] }}</a>
                                @foreach ($item['children'] as $child)
                                    <a href="{{ $child['url'] }}" target="{{ $child['target'] }}" @if ($child['target'] === '_blank') rel="noopener noreferrer" @endif class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $child['label'] }}</a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                @if (Route::has('rfq.create'))
                    <a href="{{ route('rfq.create') }}" class="hidden rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 sm:inline-block">Minta Penawaran</a>
                @endif
            </div>
        </div>

        <details class="border-t border-slate-200 lg:hidden">
            <summary class="cursor-pointer list-none px-4 py-2 text-sm font-medium text-slate-700">☰ Menu</summary>
        <nav id="menu-mobile" class="dropdown-panel px-4 pb-3" aria-label="Navigasi utama (mobile)">
            @foreach ($headerMenu as $item)
                <a href="{{ $item['url'] }}" target="{{ $item['target'] }}" class="block rounded px-2 py-2 text-sm text-slate-700 hover:bg-slate-50">{{ $item['label'] }}</a>
                @foreach ($item['children'] as $child)
                    <a href="{{ $child['url'] }}" target="{{ $child['target'] }}" class="block rounded py-2 pl-6 text-sm text-slate-600 hover:bg-slate-50">{{ $child['label'] }}</a>
                @endforeach
            @endforeach
            @if (Route::has('rfq.create'))
                <a href="{{ route('rfq.create') }}" class="mt-2 block rounded-md bg-slate-900 px-4 py-2 text-center text-sm font-semibold text-white">Minta Penawaran</a>
            @endif
        </nav>
        </details>
    </header>

    <main id="konten" data-reveal-root class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 text-sm sm:px-6 md:grid-cols-3">
            <div>
                <p class="font-semibold text-slate-900">{{ $site['company_legal_name'] ?: $siteName }}</p>
                @if ($site['company_address'])
                    <p class="mt-2 whitespace-pre-line text-slate-600">{{ $site['company_address'] }}</p>
                @endif
            </div>
            <div class="space-y-1 text-slate-600">
                @if ($site['company_phone']) <p>Telepon: {{ $site['company_phone'] }}</p> @endif
                @if ($site['company_email']) <p>Email: <a href="mailto:{{ $site['company_email'] }}" class="hover:underline">{{ $site['company_email'] }}</a></p> @endif
                @if ($site['company_business_hours']) <p class="whitespace-pre-line">{{ $site['company_business_hours'] }}</p> @endif
                <div class="flex flex-wrap gap-3 pt-2">
                    @foreach (['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_linkedin' => 'LinkedIn', 'social_youtube' => 'YouTube'] as $key => $label)
                        @if ($site[$key])
                            <a href="{{ $site[$key] }}" target="_blank" rel="noopener noreferrer" class="text-slate-700 hover:underline">{{ $label }}</a>
                        @endif
                    @endforeach
                </div>
            </div>
            @if ($footerMenu !== [])
                <nav aria-label="Navigasi footer">
                    <ul class="space-y-1">
                        @foreach ($footerMenu as $item)
                            <li><a href="{{ $item['url'] }}" target="{{ $item['target'] }}" class="text-slate-600 hover:text-slate-900 hover:underline">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
        <p class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">© {{ now()->timezone(config('app.business_timezone'))->year }} {{ $site['company_legal_name'] ?: $siteName }}</p>
    </footer>
</body>
</html>
