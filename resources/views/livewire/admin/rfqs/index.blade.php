<div class="space-y-5">
    <x-admin.page-header title="RFQ" :description="$this->canViewAll ? 'Semua permintaan penawaran.' : 'Permintaan penawaran yang ditugaskan kepada Anda.'">
        @can('export', \App\Models\Rfq::class)
            <x-slot:actions>
                <button type="button" wire:click="export" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Ekspor CSV</button>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <div @class(['grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2', 'lg:grid-cols-3' => $this->canViewAll])>
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nomor, perusahaan, kontak, email" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Status</span>
            <select wire:model.live="status" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @if ($this->canViewAll)
            <label class="text-sm">
                <span class="text-slate-600">PIC</span>
                <select wire:model.live="assignee" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    <option value="none">Belum ada PIC</option>
                    @foreach ($this->assigneeOptions as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->rfqs->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Tidak ada RFQ{{ $search !== '' || $status !== '' || $assignee !== '' ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nomor</th>
                            <th scope="col" class="px-4 py-3">Perusahaan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">PIC</th>
                            <th scope="col" class="px-4 py-3">Masuk (WIB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->rfqs as $rfq)
                            <tr wire:key="rfq-{{ $rfq->id }}" class="hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.rfqs.show', $rfq) }}" class="font-medium text-slate-900 underline-offset-2 hover:underline">{{ $rfq->rfq_number }}</a>
                                    <div class="text-xs text-slate-500">{{ $rfq->items_count }} item</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-slate-900">{{ $rfq->company_name }}</div>
                                    <div class="text-slate-500">{{ $rfq->contact_name }}</div>
                                </td>
                                <td class="px-4 py-3">@include('livewire.admin.rfqs.partials.status-badge', ['status' => $rfq->status])</td>
                                <td class="px-4 py-3 text-slate-600">{{ $rfq->assignedUser?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $rfq->requested_at->timezone(config('app.business_timezone'))->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->rfqs->links() }}</div>
        @endif
    </div>
</div>
