<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin' }} · PT Intan Sejati</title>
    <x-favicons />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
<div x-data="{ sidebarOpen: false }" class="min-h-screen lg:flex">
    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
         x-on:click="sidebarOpen = false" x-cloak></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full transform bg-slate-900 text-slate-200 transition-transform duration-200 lg:static lg:translate-x-0"
           x-bind:class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
           aria-label="Navigasi admin">
        <div class="flex h-16 items-center justify-between px-5">
            <a href="{{ route('admin.dashboard') }}" class="flex min-w-0 items-center rounded-md bg-white px-2 py-1.5">
                <img src="{{ asset('images/brand/logo-isk.png') }}" alt="PT Intan Sejati Klaten" width="640" height="99" class="h-auto w-44">
            </a>
            <button type="button" class="rounded p-1 text-slate-400 hover:text-white lg:hidden" x-on:click="sidebarOpen = false" aria-label="Tutup menu">✕</button>
        </div>
        <nav class="space-y-1 px-3 py-4 text-sm">
            @foreach (\App\Support\AdminNavigation::itemsFor(auth()->user()) as $item)
                <a href="{{ $item['url'] }}"
                   @class([
                       'flex items-center rounded-md px-3 py-2',
                       'bg-slate-800 font-medium text-white' => $item['active'],
                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! $item['active'],
                   ])
                   @if ($item['active']) aria-current="page" @endif>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Topbar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <button type="button" class="rounded p-2 text-slate-600 hover:bg-slate-100 lg:hidden" x-on:click="sidebarOpen = true" aria-label="Buka menu">☰</button>
                <h1 class="text-base font-semibold text-slate-900">{{ $title ?? 'Admin' }}</h1>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <span class="hidden text-slate-600 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-slate-300 px-3 py-1.5 text-slate-700 hover:bg-slate-50">Keluar</button>
                </form>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
