<div class="space-y-6">
    <section>
        <h2 class="text-lg font-semibold text-slate-900">Selamat datang, {{ auth()->user()->name }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            Role: {{ auth()->user()->roles->where('is_active', true)->pluck('name')->join(', ') ?: 'belum ada role' }}
        </p>
    </section>

    @if (count($this->cards) === 0)
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
            Belum ada modul yang dapat Anda akses. Hubungi administrator bila Anda memerlukan akses tambahan.
        </div>
    @else
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan">
            @foreach ($this->cards as $card)
                <a href="{{ $card['url'] }}" class="block rounded-xl border border-slate-200 bg-white p-5 shadow-sm hover:border-slate-400">
                    <p class="text-sm text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($card['value']) }}</p>
                    <p class="mt-1 text-xs text-slate-400">{{ $card['hint'] }}</p>
                </a>
            @endforeach
        </section>
    @endif

    @if ($this->recentRfqs->isNotEmpty())
        <section class="rounded-xl border border-slate-200 bg-white" aria-labelledby="recent-rfq-heading">
            <h3 id="recent-rfq-heading" class="border-b border-slate-200 px-5 py-3 text-sm font-semibold text-slate-900">RFQ terbaru</h3>
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->recentRfqs as $rfq)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm" wire:key="recent-rfq-{{ $rfq->id }}">
                        <a href="{{ route('admin.rfqs.show', $rfq) }}" class="min-w-0">
                            <span class="font-medium text-slate-900 hover:underline">{{ $rfq->rfq_number }}</span>
                            <span class="text-slate-500">· {{ $rfq->company_name }}</span>
                        </a>
                        <span class="flex items-center gap-2 text-xs text-slate-500">
                            @include('livewire.admin.rfqs.partials.status-badge', ['status' => $rfq->status])
                            {{ $rfq->assignedUser?->name ?? 'Tanpa PIC' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
