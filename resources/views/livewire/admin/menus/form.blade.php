<div class="max-w-2xl space-y-5">
    <x-admin.page-header :title="$menuId ? 'Ubah menu' : 'Tambah menu'">
        <x-slot:actions>
            <a href="{{ route('admin.menus.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" novalidate>
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama menu</label>
            <input wire:model.live.debounce.500ms="name" id="name" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
            <input wire:model.blur="slug" id="slug" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
            @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="location" class="block text-sm font-medium text-slate-700">Lokasi</label>
                <select wire:model="location" id="location" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Tidak ditempatkan</option>
                    @foreach ($locations as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @error('location') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="status" class="block text-sm font-medium text-slate-700">Status</label>
                <select wire:model="status" id="status" @disabled(! $this->canPublish) class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @unless ($this->canPublish)
                    <p class="mt-1 text-xs text-slate-500">Mengaktifkan menu memerlukan izin publikasi menu.</p>
                @endunless
                @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
            <a href="{{ route('admin.menus.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button>
        </div>
    </form>
</div>
