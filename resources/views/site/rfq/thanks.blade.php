@extends('layouts.site')

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-20 text-center sm:px-6">
        <h1 class="text-3xl font-semibold text-slate-900">Permintaan terkirim</h1>
        <p class="mt-4 text-slate-600">Terima kasih. Permintaan penawaran Anda sudah kami terima dengan nomor referensi:</p>
        <p class="mt-4 inline-block rounded-md bg-slate-100 px-4 py-2 font-mono text-lg font-semibold text-slate-900">{{ $rfqNumber }}</p>
        <p class="mt-4 text-sm text-slate-500">Simpan nomor ini untuk komunikasi selanjutnya dengan tim kami.</p>
        <a href="{{ route('home') }}" class="mt-8 inline-block rounded-md border border-slate-300 px-5 py-2.5 text-sm text-slate-700 hover:bg-slate-50">Kembali ke beranda</a>
    </div>
@endsection
