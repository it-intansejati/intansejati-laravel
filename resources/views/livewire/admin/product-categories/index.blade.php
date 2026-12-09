<div class="space-y-5">
    <x-admin.page-header title="Kategori Produk" description="Kelompok produk, maksimal dua level (kategori dan sub-kategori).">
        @can('create', \App\Models\ProductCategory::class)
            <x-slot:actions>
                <a href="{{ route('admin.product-categories.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah kategori</a>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nama atau slug" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="flex items-end gap-2 text-sm text-slate-700">
            <input wire:model.live="trashed" type="checkbox" class="mb-2.5 rounded border-slate-300">
            <span class="mb-2">Tampilkan kategori terhapus</span>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->categories->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">
                {{ $this->isFlatList ? 'Tidak ada kategori yang cocok.' : 'Belum ada kategori produk.' }}
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Nama</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Produk</th>
                            <th scope="col" class="px-4 py-3">Urutan</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->categories as $category)
                            @include('livewire.admin.product-categories.partials.row', ['category' => $category, 'isChild' => false])
                            @unless ($this->isFlatList)
                                @foreach ($category->children as $child)
                                    @include('livewire.admin.product-categories.partials.row', ['category' => $child, 'isChild' => true])
                                @endforeach
                            @endunless
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
