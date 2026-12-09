<div class="max-w-5xl space-y-5">
    <x-admin.page-header title="Kategori Artikel" description="Setiap artikel memiliki tepat satu kategori.">
        <x-slot:actions>
            <a href="{{ route('admin.articles.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Artikel</a>
            @can('create', \App\Models\ArticleCategory::class)
                @if ($editingId === null)
                    <button type="button" wire:click="create" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah kategori</button>
                @endif
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    @if ($editingId !== null)
        <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-300 bg-white p-5 sm:p-6" novalidate>
            <h3 class="text-sm font-semibold text-slate-900">{{ $editingId === 0 ? 'Kategori baru' : 'Ubah kategori' }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Nama</label>
                    <input wire:model.live.debounce.500ms="name" id="name" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="slug" class="block text-sm font-medium text-slate-700">Slug</label>
                    <input wire:model.blur="slug" id="slug" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('slug') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="status" class="block text-sm font-medium text-slate-700">Status</label>
                    <select wire:model="status" id="status" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\ArticleCategory::statusOptions() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Kategori nonaktif tidak dapat dipilih untuk artikel baru.</p>
                    @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="sort_order" class="block text-sm font-medium text-slate-700">Urutan</label>
                    <input wire:model="sort_order" id="sort_order" type="number" min="0" max="65535" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('sort_order') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea wire:model="description" id="description" rows="3" maxlength="2000" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="cancel" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button>
            </div>
        </form>
    @endif

    <label class="flex items-center gap-2 text-sm text-slate-700">
        <input wire:model.live="trashed" type="checkbox" class="rounded border-slate-300">
        Tampilkan kategori terhapus
    </label>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->categories->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">{{ $trashed ? 'Tidak ada kategori terhapus.' : 'Belum ada kategori artikel.' }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Artikel</th>
                            <th scope="col" class="px-4 py-3">Urutan</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->categories as $category)
                            <tr wire:key="article-category-{{ $category->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $category->name }}</div>
                                    <div class="text-slate-500">{{ $category->slug }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($category->trashed())
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                    @else
                                        <span @class(['rounded-full px-2 py-0.5 text-xs', 'bg-emerald-100 text-emerald-800' => $category->isActive(), 'bg-slate-100 text-slate-700' => ! $category->isActive()])>
                                            {{ \App\Models\ArticleCategory::statusOptions()[$category->status] ?? $category->status }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $category->articles_count }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $category->sort_order }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($category->trashed())
                                            @can('restore', $category)
                                                <button type="button" wire:click="restore({{ $category->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                            @endcan
                                        @else
                                            @can('update', $category)
                                                <button type="button" wire:click="edit({{ $category->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</button>
                                            @endcan
                                            @can('delete', $category)
                                                <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori {{ $category->name }}?"
                                                        class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
