<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Halaman tidak ditemukan</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 font-sans text-slate-800 antialiased">
    <main class="max-w-md text-center">
        <p class="text-sm font-semibold text-slate-500">404</p>
        <h1 class="mt-2 text-2xl font-semibold text-slate-900">Halaman tidak ditemukan</h1>
        <p class="mt-3 text-slate-600">Halaman yang Anda cari tidak tersedia atau sudah dipindahkan.</p>
        <a href="{{ url('/') }}" class="mt-6 inline-block rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Ke beranda</a>
    </main>
</body>
</html>
