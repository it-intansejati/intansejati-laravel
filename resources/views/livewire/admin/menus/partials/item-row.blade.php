<li wire:key="item-{{ $item->id }}" @class(['flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between', 'pl-10 bg-slate-50/60' => $level === 1])>
    <div class="min-w-0">
        <p class="text-sm font-medium text-slate-900">
            @if ($level === 1) <span class="text-slate-400" aria-hidden="true">↳</span> @endif
            {{ $item->label }}
            @unless ($item->is_active) <span class="ml-1 rounded bg-slate-200 px-1.5 py-0.5 text-[11px] text-slate-600">tersembunyi</span> @endunless
            @if ($item->target === '_blank') <span class="ml-1 text-[11px] text-slate-500">tab baru</span> @endif
        </p>
        <p class="truncate text-xs text-slate-500">
            @switch($item->linkType())
                @case('page')
                    Halaman: {{ $item->page?->title ?? '(halaman dihapus)' }}
                    @break
                @case('route')
                    Sistem: {{ \App\Support\PublicRoutes::MENU_TARGETS[$item->route_name] ?? $item->route_name }}
                    @break
                @default
                    URL: {{ $item->url }}
            @endswitch
        </p>
    </div>
    @if ($this->canEdit)
        <div class="flex shrink-0 flex-wrap gap-2">
            <button type="button" wire:click="move({{ $item->id }}, 'up')" @disabled($isFirst) class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50 disabled:opacity-40" aria-label="Naikkan {{ $item->label }}">↑</button>
            <button type="button" wire:click="move({{ $item->id }}, 'down')" @disabled($isLast) class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50 disabled:opacity-40" aria-label="Turunkan {{ $item->label }}">↓</button>
            <button type="button" wire:click="edit({{ $item->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</button>
            <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus item {{ $item->label }}?{{ $level === 0 && $item->children->isNotEmpty() ? ' Sub-item akan dipindah ke level atas.' : '' }}"
                    class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
        </div>
    @endif
</li>
