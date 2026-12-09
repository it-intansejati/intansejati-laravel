<div class="max-w-5xl space-y-5">
    <x-admin.page-header :title="'Item menu: '.$this->menu->name" :description="(\App\Models\Menu::LOCATIONS[$this->menu->location] ?? 'Tanpa lokasi').' · '.($this->menu->isActive() ? 'Aktif' : 'Nonaktif')">
        <x-slot:actions>
            <a href="{{ route('admin.menus.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kembali</a>
            @if ($this->canEdit && $editingId === null)
                <button type="button" wire:click="create" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah item</button>
            @endif
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    @if ($editingId !== null)
        <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-300 bg-white p-5 sm:p-6" novalidate>
            <h3 class="text-sm font-semibold text-slate-900">{{ $editingId === 0 ? 'Item baru' : 'Ubah item' }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="label" class="block text-sm font-medium text-slate-700">Label</label>
                    <input wire:model="label" id="label" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('label') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="parent_id" class="block text-sm font-medium text-slate-700">Induk</label>
                    <select wire:model="parent_id" id="parent_id" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        <option value="">— Level atas —</option>
                        @foreach ($this->parentOptions as $option)
                            <option value="{{ $option->id }}">{{ $option->label }}</option>
                        @endforeach
                    </select>
                    @error('parent_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <fieldset>
                <legend class="text-sm font-medium text-slate-700">Tujuan tautan</legend>
                <div class="mt-2 flex flex-wrap gap-4 text-sm">
                    <label class="flex items-center gap-2"><input wire:model.live="linkType" type="radio" value="page"> Halaman</label>
                    <label class="flex items-center gap-2"><input wire:model.live="linkType" type="radio" value="route"> Halaman sistem</label>
                    <label class="flex items-center gap-2"><input wire:model.live="linkType" type="radio" value="url"> URL</label>
                </div>
                <div class="mt-3">
                    @if ($linkType === 'page')
                        <select wire:model="page_id" aria-label="Halaman" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih halaman…</option>
                            @foreach ($this->pageOptions as $pageOption)
                                <option value="{{ $pageOption->id }}">{{ $pageOption->title }} (/{{ $pageOption->slug }}){{ $pageOption->status->value !== 'published' ? ' — '.$pageOption->status->label() : '' }}</option>
                            @endforeach
                        </select>
                        @error('page_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @elseif ($linkType === 'route')
                        <select wire:model="route_name" aria-label="Halaman sistem" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih halaman sistem…</option>
                            @foreach ($routeTargets as $value => $routeLabel)
                                <option value="{{ $value }}">{{ $routeLabel }}</option>
                            @endforeach
                        </select>
                        @error('route_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @else
                        <input wire:model="url" type="text" maxlength="2048" placeholder="/halaman atau https://…" aria-label="URL" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @error('url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @endif
                </div>
            </fieldset>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="target" class="block text-sm font-medium text-slate-700">Buka di</label>
                    <select wire:model="target" id="target" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($targets as $value => $targetLabel)
                            <option value="{{ $value }}">{{ $targetLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <label class="flex items-center gap-2 self-end text-sm text-slate-700">
                    <input wire:model="is_active" type="checkbox" class="rounded border-slate-300"> Tampilkan item
                </label>
            </div>

            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <button type="button" wire:click="cancel" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan item</button>
            </div>
        </form>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white">
        @if ($this->tree->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Menu ini belum memiliki item.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->tree as $item)
                    @include('livewire.admin.menus.partials.item-row', ['item' => $item, 'level' => 0, 'isFirst' => $loop->first, 'isLast' => $loop->last])
                    @foreach ($item->children as $child)
                        @include('livewire.admin.menus.partials.item-row', ['item' => $child, 'level' => 1, 'isFirst' => $loop->first, 'isLast' => $loop->last])
                    @endforeach
                @endforeach
            </ul>
        @endif
    </div>
</div>
