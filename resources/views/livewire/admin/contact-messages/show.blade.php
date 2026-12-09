@php
    $message = $this->message;
    $timezone = config('app.business_timezone');
@endphp
<div class="max-w-4xl space-y-5">
    <x-admin.page-header :title="$message->subject ?: '(tanpa subjek)'" :description="'Diterima '.$message->created_at?->timezone($timezone)->format('d M Y H:i').' WIB · '.$message->statusLabel()">
        <x-slot:actions>
            <a href="{{ route('admin.contact-messages.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div><dt class="text-slate-500">Nama</dt><dd class="text-slate-900">{{ $message->name }}</dd></div>
            <div><dt class="text-slate-500">Email</dt><dd class="break-all text-slate-900">{{ $message->email }}</dd></div>
            <div><dt class="text-slate-500">Telepon</dt><dd class="text-slate-900">{{ $message->phone ?? '—' }}</dd></div>
            <div class="sm:col-span-3"><dt class="text-slate-500">Halaman asal</dt><dd class="break-all text-slate-900">{{ $message->source_url ?? '—' }}</dd></div>
        </dl>
        <p class="mt-4 whitespace-pre-line rounded-md bg-slate-50 p-4 text-sm text-slate-800">{{ $message->message }}</p>
        @if ($message->handler || $message->handled_at)
            <p class="mt-3 text-xs text-slate-500">
                Ditangani {{ $message->handler?->name ?? 'pengguna dihapus' }} pada {{ $message->handled_at?->timezone($timezone)->format('d M Y H:i') }} WIB
            </p>
        @endif
    </section>

    <div class="flex flex-wrap gap-2">
        @can('update', $message)
            @foreach (\App\Models\ContactMessage::statusOptions() as $value => $label)
                @continue($value === $message->status)
                <button type="button" wire:click="setStatus('{{ $value }}')" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Tandai {{ strtolower($label) }}</button>
            @endforeach
        @endcan
        @can('delete', $message)
            <button type="button" wire:click="delete" wire:confirm="Hapus pesan ini? Pesan dapat dipulihkan."
                    class="rounded-md border border-red-300 px-3 py-1.5 text-sm text-red-700 hover:bg-red-50">Hapus</button>
        @endcan
    </div>
</div>
