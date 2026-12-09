<div class="space-y-5">
    <x-admin.page-header :title="'Permission: '.$this->role->name"
                         :description="$this->canEdit ? 'Centang permission yang dimiliki role ini.' : 'Mode lihat saja.'">
        <x-slot:actions>
            <a href="{{ route('admin.roles.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if ($this->role->slug === \App\Models\Role::SUPER_ADMIN)
        <x-admin.alert type="warning" message="Super Admin melewati pemeriksaan permission secara terpusat; daftarnya tidak dapat diubah." />
    @elseif (! $this->canEdit && auth()->user()->hasRole($this->role->slug))
        <x-admin.alert type="warning" message="Anda tidak dapat mengubah permission role yang Anda miliki sendiri." />
    @endif

    @if ($this->differsFromDefault)
        <x-admin.alert type="warning" message="Permission role ini berbeda dari default keputusan arsitektur (dokumen 07)." />
    @endif

    @error('selected') <x-admin.alert type="error" :message="$message" /> @enderror

    <form wire:submit="save" class="space-y-4">
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($this->modules as $module => $definition)
                <fieldset wire:key="module-{{ $module }}" class="rounded-xl border border-slate-200 bg-white p-4">
                    <legend class="px-1 text-sm font-semibold text-slate-800">{{ $definition['label'] }}</legend>
                    <div class="mt-2 space-y-1.5">
                        @foreach ($definition['permissions'] as $slug => $label)
                            <label wire:key="perm-{{ $slug }}" class="flex items-center gap-2 text-sm text-slate-700">
                                <input wire:model="selected" type="checkbox" value="{{ $slug }}" class="rounded border-slate-300" @disabled(! $this->canEdit)>
                                <span>{{ $label }}</span>
                                <span class="text-xs text-slate-400">{{ $slug }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>

        @if ($this->canEdit)
            <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 pt-4">
                <button type="button" wire:click="resetToDefault" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembalikan ke default</button>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
            </div>
        @endif
    </form>
</div>
