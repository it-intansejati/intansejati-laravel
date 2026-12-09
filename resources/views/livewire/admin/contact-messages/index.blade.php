<div class="space-y-5">
    <x-admin.page-header title="Pesan Kontak" description="Pesan dari formulir kontak website.">
        @can('export', \App\Models\ContactMessage::class)
            <x-slot:actions>
                <button type="button" wire:click="export" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Ekspor CSV</button>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nama, email, atau subjek" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Status</span>
            <select wire:model.live="status" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua kecuali spam</option>
                @foreach (\App\Models\ContactMessage::statusOptions() as $value => $label)
                    <option value="{{ $value }}">{{ $label }} ({{ $this->counts[$value] ?? 0 }})</option>
                @endforeach
                <option value="trashed">Terhapus</option>
            </select>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->messages->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Tidak ada pesan{{ $search !== '' || $status !== '' ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->messages as $message)
                    <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center" wire:key="message-{{ $message->id }}">
                        <div class="min-w-0 flex-1 text-sm">
                            <p @class(['truncate text-slate-900', 'font-semibold' => $message->status === 'new'])>
                                {{ $message->subject ?: '(tanpa subjek)' }}
                            </p>
                            <p class="truncate text-slate-500">{{ $message->name }} · {{ $message->email }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $message->created_at?->timezone(config('app.business_timezone'))->format('d M Y H:i') }} WIB ·
                                {{ $message->trashed() ? 'Terhapus' : $message->statusLabel() }}
                                @if ($message->handler) · ditangani {{ $message->handler->name }} @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($message->trashed())
                                @can('restore', $message)
                                    <button type="button" wire:click="restore({{ $message->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                @endcan
                            @else
                                <a href="{{ route('admin.contact-messages.show', $message) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Buka</a>
                                @can('delete', $message)
                                    <button type="button" wire:click="delete({{ $message->id }})" wire:confirm="Hapus pesan ini? Pesan dapat dipulihkan."
                                            class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                @endcan
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->messages->links() }}</div>
        @endif
    </div>
</div>
