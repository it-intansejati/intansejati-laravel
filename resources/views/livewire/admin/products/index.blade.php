<div class="space-y-5">
    <x-admin.page-header title="Produk" description="Katalog produk beserta gambar, spesifikasi, dan kategorinya.">
        @can('create', \App\Models\Product::class)
            <x-slot:actions>
                <a href="{{ route('admin.products.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah produk</a>
            </x-slot:actions>
        @endcan
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nama, slug, atau SKU" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Status</span>
            <select wire:model.live="status" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua (belum dihapus)</option>
                @foreach (\App\Enums\PublicationStatus::options() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
                <option value="trashed">Terhapus</option>
            </select>
        </label>
        <label class="text-sm">
            <span class="text-slate-600">Kategori</span>
            <select wire:model.live="category" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                <option value="">Semua kategori</option>
                @foreach ($this->categoryOptions as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex items-end gap-2 text-sm text-slate-700">
            <input wire:model.live="featuredOnly" type="checkbox" class="mb-2.5 rounded border-slate-300">
            <span class="mb-2">Hanya produk unggulan</span>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->products->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada produk{{ $search !== '' || $status !== '' || $category !== '' || $featuredOnly ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Produk</th>
                            <th scope="col" class="px-4 py-3">Kategori</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Diperbarui</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->products as $product)
                            <tr wire:key="product-{{ $product->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">
                                        {{ $product->name }}
                                        @if ($product->is_featured)
                                            <span class="ml-1 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-normal text-indigo-800">Unggulan</span>
                                        @endif
                                    </div>
                                    <div class="text-slate-500">{{ $product->slug }}@if ($product->sku) · SKU {{ $product->sku }}@endif</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $product->categories->pluck('name')->join(', ') ?: '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($product->trashed())
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                    @else
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs',
                                            'bg-emerald-100 text-emerald-800' => $product->status === \App\Enums\PublicationStatus::Published,
                                            'bg-slate-100 text-slate-700' => $product->status === \App\Enums\PublicationStatus::Draft,
                                            'bg-amber-100 text-amber-800' => $product->status === \App\Enums\PublicationStatus::Archived,
                                        ])>{{ $product->status->label() }}</span>
                                        @if ($product->status === \App\Enums\PublicationStatus::Published && $product->published_at?->isFuture())
                                            <span class="ml-1 text-xs text-slate-500">terjadwal</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    {{ $product->updated_at?->timezone(config('app.business_timezone'))->format('d M Y H:i') }}
                                    @if ($product->updater) <span class="block text-xs text-slate-400">{{ $product->updater->name }}</span> @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($product->trashed())
                                            @can('restore', $product)
                                                <button type="button" wire:click="restore({{ $product->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                            @endcan
                                        @else
                                            @can('update', $product)
                                                <a href="{{ route('admin.products.edit', $product) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                            @endcan
                                            @can('delete', $product)
                                                <button type="button" wire:click="delete({{ $product->id }})" wire:confirm="Hapus produk {{ $product->name }}? Produk dapat dipulihkan."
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
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->products->links() }}</div>
        @endif
    </div>
</div>
