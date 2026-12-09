@php
    $rfq = $this->rfq;
    $user = auth()->user();
    $timezone = config('app.business_timezone');
    $canUpdateStatus = $user->can('updateStatus', $rfq);
    $canAssign = $user->can('assign', $rfq);
    $canViewInternal = $user->can('viewInternalNotes', $rfq);
    $canDownload = $user->can('downloadAttachment', $rfq);
    $activityLabels = [
        'created' => 'RFQ masuk',
        'status_changed' => 'Status diubah',
        'assigned' => 'PIC diubah',
        'internal_note_added' => 'Catatan internal diperbarui',
        'attachment_uploaded' => 'Lampiran diunggah',
        'attachment_removed' => 'Lampiran dihapus',
        'attachment_downloaded' => 'Lampiran diunduh',
        'exported' => 'Diekspor',
        'contacted_customer' => 'Pelanggan dihubungi',
        'anonymized' => 'Data dianonimkan',
        'attachment_purged' => 'Lampiran dibersihkan',
    ];
@endphp
<div class="max-w-6xl space-y-5">
    <x-admin.page-header :title="$rfq->rfq_number" :description="'Masuk '.$rfq->requested_at->timezone($timezone)->format('d M Y H:i').' WIB'">
        <x-slot:actions>
            <a href="{{ route('admin.rfqs.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="customer-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="customer-heading" class="text-base font-semibold text-slate-900">Pemohon</h2>
                    @include('livewire.admin.rfqs.partials.status-badge', ['status' => $rfq->status])
                </div>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Perusahaan</dt><dd class="text-slate-900">{{ $rfq->company_name }}</dd></div>
                    <div><dt class="text-slate-500">Kontak</dt><dd class="text-slate-900">{{ $rfq->contact_name }}</dd></div>
                    <div><dt class="text-slate-500">Email</dt><dd class="break-all text-slate-900">{{ $rfq->email }}</dd></div>
                    <div><dt class="text-slate-500">Telepon</dt><dd class="text-slate-900">{{ $rfq->phone }}</dd></div>
                    <div><dt class="text-slate-500">Negara</dt><dd class="text-slate-900">{{ $rfq->country ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Halaman asal</dt><dd class="break-all text-slate-900">{{ $rfq->source_url ?? '—' }}</dd></div>
                </dl>
                @if ($rfq->message)
                    <div class="mt-4 text-sm">
                        <p class="text-slate-500">Pesan</p>
                        <p class="mt-1 whitespace-pre-line rounded-md bg-slate-50 p-3 text-slate-800">{{ $rfq->message }}</p>
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="items-heading">
                <h2 id="items-heading" class="text-base font-semibold text-slate-900">Item ({{ $rfq->items->count() }})</h2>
                @if ($rfq->items->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Tidak ada item.</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th scope="col" class="py-2 pr-4">Produk</th>
                                    <th scope="col" class="py-2 pr-4">Jumlah</th>
                                    <th scope="col" class="py-2 pr-4">Target</th>
                                    <th scope="col" class="py-2">Spesifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rfq->items as $item)
                                    <tr wire:key="rfq-item-{{ $item->id }}">
                                        <td class="py-2 pr-4">
                                            <div class="text-slate-900">{{ $item->product_name }}</div>
                                            <div class="text-xs text-slate-500">
                                                {{ $item->product_sku ? 'SKU '.$item->product_sku : '' }}
                                                @if ($item->product_id === null) (produk tidak lagi terhubung) @endif
                                            </div>
                                        </td>
                                        <td class="py-2 pr-4 text-slate-700">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} {{ $item->unit }}</td>
                                        <td class="py-2 pr-4 text-slate-700">{{ $item->target_date?->format('d M Y') ?? '—' }}</td>
                                        <td class="py-2 text-slate-700">
                                            @if (is_array($item->specifications_snapshot) && $item->specifications_snapshot !== [])
                                                <ul class="text-xs">
                                                    @foreach ($item->specifications_snapshot as $key => $value)
                                                        <li>{{ is_string($key) ? $key.': ' : '' }}{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="attachments-heading">
                <h2 id="attachments-heading" class="text-base font-semibold text-slate-900">Lampiran ({{ $rfq->attachments->count() }})</h2>
                @if ($rfq->attachments->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Tidak ada lampiran.</p>
                @else
                    <ul class="mt-3 divide-y divide-slate-100 text-sm" role="list">
                        @foreach ($rfq->attachments as $attachment)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-2" wire:key="attachment-{{ $attachment->id }}">
                                <div class="min-w-0">
                                    <p class="truncate text-slate-900">{{ $attachment->original_name }}</p>
                                    <p class="text-xs text-slate-500">{{ $attachment->mime_type }} · {{ number_format($attachment->size_bytes / 1024, 0, ',', '.') }} KB</p>
                                </div>
                                @if (! $attachment->purge_status->allowsDownload())
                                    <span class="text-xs text-slate-500">Tidak tersedia (dibersihkan)</span>
                                @elseif ($canDownload)
                                    <a href="{{ route('admin.rfqs.attachments.download', [$rfq, $attachment]) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Unduh</a>
                                @else
                                    <span class="text-xs text-slate-500">Tidak ada izin unduh</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="timeline-heading">
                <h2 id="timeline-heading" class="text-base font-semibold text-slate-900">Riwayat aktivitas</h2>
                @if ($rfq->activities->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada aktivitas.</p>
                @else
                    <ol class="mt-3 space-y-3 text-sm">
                        @foreach ($rfq->activities->sortByDesc('id') as $activity)
                            <li class="border-l-2 border-slate-200 pl-3" wire:key="activity-{{ $activity->id }}">
                                <p class="text-slate-900">
                                    {{ $activityLabels[$activity->activity_type] ?? $activity->activity_type }}
                                    @if ($activity->activity_type === 'status_changed')
                                        : {{ \App\Enums\RfqStatus::tryFrom((string) $activity->old_value)?->label() ?? $activity->old_value }} → {{ \App\Enums\RfqStatus::tryFrom((string) $activity->new_value)?->label() ?? $activity->new_value }}
                                    @elseif ($activity->activity_type === 'assigned')
                                        : {{ $activity->old_value ? ($this->userNames[(int) $activity->old_value] ?? 'pengguna #'.$activity->old_value) : 'tanpa PIC' }} → {{ $activity->new_value ? ($this->userNames[(int) $activity->new_value] ?? 'pengguna #'.$activity->new_value) : 'tanpa PIC' }}
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ $activity->created_at->timezone($timezone)->format('d M Y H:i') }} ·
                                    {{ $activity->user_id ? ($this->userNames[$activity->user_id] ?? 'pengguna dihapus') : 'Sistem/pengunjung' }}
                                </p>
                                @if ($activity->note)
                                    <p class="mt-1 whitespace-pre-line text-slate-700">{{ $activity->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <div class="space-y-5">
            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="status-heading">
                <h2 id="status-heading" class="text-sm font-semibold text-slate-900">Status</h2>
                @if ($rfq->status->isTerminal())
                    <p class="mt-2 text-sm text-slate-500">Status {{ $rfq->status->label() }} adalah status akhir.</p>
                @elseif ($canUpdateStatus)
                    <form wire:submit="changeStatus" class="mt-3 space-y-3" novalidate>
                        <select wire:model.live="targetStatus" aria-label="Status tujuan" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih status tujuan…</option>
                            @foreach ($rfq->status->allowedTransitions() as $option)
                                <option value="{{ $option->value }}">{{ $option->label() }}</option>
                            @endforeach
                        </select>
                        @error('targetStatus') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <textarea wire:model="statusNote" rows="2" maxlength="2000" aria-label="Catatan status"
                                  placeholder="{{ in_array($targetStatus, $reasonRequired, true) ? 'Alasan (wajib)' : 'Catatan (opsional)' }}"
                                  class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                        @error('statusNote') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="w-full rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Ubah status</button>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-500">Anda tidak memiliki izin mengubah status.</p>
                @endif
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="pic-heading">
                <h2 id="pic-heading" class="text-sm font-semibold text-slate-900">PIC</h2>
                <p class="mt-1 text-sm text-slate-700">{{ $rfq->assignedUser?->name ?? 'Belum ada PIC' }}</p>
                @if ($canAssign)
                    <form wire:submit="assign" class="mt-3 space-y-3" novalidate>
                        <select wire:model="assigneeId" aria-label="PIC" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— Tanpa PIC —</option>
                            @foreach ($this->assigneeOptions as $option)
                                <option value="{{ $option->id }}">{{ $option->name }}</option>
                            @endforeach
                        </select>
                        @error('assigneeId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="w-full rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Simpan PIC</button>
                    </form>
                @endif
            </section>

            @if ($canViewInternal)
                <section class="rounded-xl border border-amber-200 bg-amber-50 p-5" aria-labelledby="notes-heading">
                    <h2 id="notes-heading" class="text-sm font-semibold text-slate-900">Catatan internal</h2>
                    <p class="mt-1 text-xs text-slate-600">Ringkasan terbaru untuk tim. Tidak terlihat pelanggan. Hindari menyalin data pribadi yang tidak perlu.</p>
                    <form wire:submit="saveInternalNotes" class="mt-3 space-y-3" novalidate>
                        <textarea wire:model="internalNotes" rows="5" maxlength="10000" aria-label="Catatan internal" class="block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        @error('internalNotes') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="w-full rounded-md border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-50">Simpan catatan</button>
                    </form>
                </section>
            @endif

            @if ($canUpdateStatus)
                <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="contact-heading">
                    <h2 id="contact-heading" class="text-sm font-semibold text-slate-900">Catat kontak pelanggan</h2>
                    <form wire:submit="recordContact" class="mt-3 space-y-3" novalidate>
                        <textarea wire:model="contactNote" rows="2" maxlength="2000" aria-label="Catatan kontak" placeholder="Ringkasan (opsional)" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                        @error('contactNote') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="w-full rounded-md border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Catat</button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</div>
