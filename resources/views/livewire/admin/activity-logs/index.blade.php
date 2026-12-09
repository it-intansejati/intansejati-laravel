<div class="space-y-5">
    <x-admin.page-header title="Log Aktivitas" description="Jejak audit perubahan di CMS. Log tidak dapat diubah atau dihapus dari sini.">
        @can('activity_logs.export')
            <x-slot:actions>
                <button type="button" wire:click="export" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Ekspor CSV</button>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
        <label class="text-sm">
            <span class="text-slate-600">Modul</span>
            <select wire:model.live="module" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua modul</option>
                @foreach ($this->moduleOptions as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Pengguna</span>
            <select wire:model.live="causer" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                <option value="system">Sistem / tamu</option>
                @foreach ($this->causerOptions as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Dari tanggal (WIB)</span>
            <input wire:model.live="from" type="date" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            @error('from') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Sampai tanggal (WIB)</span>
            <input wire:model.live="until" type="date" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            @error('until') <span class="mt-1 block text-red-600">{{ $message }}</span> @enderror
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->logs->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Tidak ada log yang cocok.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->logs as $log)
                    <li class="p-4 text-sm" wire:key="log-{{ $log->id }}">
                        <button type="button" wire:click="toggle({{ $log->id }})" class="flex w-full flex-wrap items-baseline justify-between gap-2 text-left" aria-expanded="{{ $expandedId === $log->id ? 'true' : 'false' }}">
                            <span>
                                <span class="font-mono text-slate-900">{{ $log->action }}</span>
                                @if ($log->subject_type) <span class="text-slate-500">· {{ $log->subject_type }} #{{ $log->subject_id }}</span> @endif
                            </span>
                            <span class="text-xs text-slate-500">
                                {{ $log->causer?->name ?? 'Sistem/tamu' }} · {{ $log->created_at?->timezone(config('app.business_timezone'))->format('d M Y H:i:s') }}
                            </span>
                        </button>
                        @if ($expandedId === $log->id)
                            <div class="mt-3 space-y-2 rounded-md bg-slate-50 p-3 text-xs text-slate-700">
                                @if ($log->description) <p>{{ $log->description }}</p> @endif
                                <pre class="overflow-x-auto whitespace-pre-wrap break-all font-mono">{{ $log->properties === null ? '—' : json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                <p>IP: {{ $log->ip_address_masked ?? '—' }} · {{ $log->user_agent ?? '—' }}</p>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->logs->links() }}</div>
        @endif
    </div>
</div>
