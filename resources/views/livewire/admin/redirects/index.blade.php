<div class="space-y-5">
    <x-admin.page-header title="Redirect" description="Pengalihan URL lama (misalnya dari website WordPress) ke halaman baru, atau penanda 410 untuk konten yang sudah dihapus.">
        @can('create', \App\Models\Redirect::class)
            @if ($editingId === null)
                <x-slot:actions>
                    <button type="button" wire:click="create" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah redirect</button>
                </x-slot:actions>
            @endif
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    @if ($editingId !== null)
        <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-300 bg-white p-5 sm:p-6" novalidate>
            <h3 class="text-sm font-semibold text-slate-900">{{ $editingId === 0 ? 'Redirect baru' : 'Ubah redirect' }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="old_url" class="block text-sm font-medium text-slate-700">URL lama</label>
                    <input wire:model="old_url" id="old_url" type="text" maxlength="2048" placeholder="/buku-majalah/" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm">
                    <p class="mt-1 text-xs text-slate-500">Path di situs ini, boleh dengan query. Huruf besar/kecil pada path dibedakan.</p>
                    @error('old_url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="status_code" class="block text-sm font-medium text-slate-700">Jenis</label>
                    <select wire:model.live="status_code" id="status_code" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statusCodes as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-end gap-2 text-sm text-slate-700">
                    <input wire:model="is_active" type="checkbox" class="mb-2.5 rounded border-slate-300">
                    <span class="mb-2">Aktif</span>
                </label>
                @if ((int) $status_code !== 410)
                    <div class="sm:col-span-2">
                        <label for="new_url" class="block text-sm font-medium text-slate-700">URL tujuan</label>
                        <input wire:model="new_url" id="new_url" type="text" maxlength="2048" placeholder="/produk/buku" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm">
                        @error('new_url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endif
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="cancel" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button>
            </div>
        </form>
    @endif

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="URL lama atau tujuan" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Filter</span>
            <select wire:model.live="filter" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($statusCodes as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
                <option value="inactive">Nonaktif</option>
            </select>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->redirects->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada redirect{{ $search !== '' || $filter !== '' ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->redirects as $redirect)
                    <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center" wire:key="redirect-{{ $redirect->id }}">
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="break-all font-mono text-slate-900">{{ $redirect->old_url }}</p>
                            <p class="break-all font-mono text-slate-500">
                                → {{ $redirect->status_code === 410 ? '410 Gone' : $redirect->new_url }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $redirect->status_code }} · {{ $redirect->is_active ? 'Aktif' : 'Nonaktif' }} · {{ number_format($redirect->hit_count, 0, ',', '.') }} hit
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @can('update', $redirect)
                                <button type="button" wire:click="edit({{ $redirect->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</button>
                                <button type="button" wire:click="toggleActive({{ $redirect->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">{{ $redirect->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            @endcan
                            @can('delete', $redirect)
                                <button type="button" wire:click="delete({{ $redirect->id }})" wire:confirm="Hapus redirect ini secara permanen? Gunakan Nonaktifkan bila ingin bisa dikembalikan."
                                        class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                            @endcan
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->redirects->links() }}</div>
        @endif
    </div>
</div>
