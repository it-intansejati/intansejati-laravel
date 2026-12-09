{{-- Expects: $category (ProductCategory with products_count), $isChild (bool) --}}
<tr wire:key="category-{{ $category->id }}">
    <td class="px-4 py-3">
        <div @class(['font-medium text-slate-900', 'pl-5' => $isChild])>
            @if ($isChild) <span class="text-slate-400" aria-hidden="true">└</span> @endif
            {{ $category->name }}
        </div>
        <div @class(['text-slate-500', 'pl-5' => $isChild])>
            /produk/{{ $category->slug }}
            @if ($category->relationLoaded('parent') && $category->parent)
                <span class="text-xs">· induk: {{ $category->parent->name }}</span>
            @endif
        </div>
    </td>
    <td class="px-4 py-3">
        @if ($category->trashed())
            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
        @else
            <span @class([
                'rounded-full px-2 py-0.5 text-xs',
                'bg-emerald-100 text-emerald-800' => $category->status === \App\Enums\PublicationStatus::Published,
                'bg-slate-100 text-slate-700' => $category->status === \App\Enums\PublicationStatus::Draft,
                'bg-amber-100 text-amber-800' => $category->status === \App\Enums\PublicationStatus::Archived,
            ])>{{ $category->status->label() }}</span>
        @endif
    </td>
    <td class="px-4 py-3 text-slate-600">{{ $category->products_count }}</td>
    <td class="px-4 py-3 text-slate-600">{{ $category->sort_order }}</td>
    <td class="px-4 py-3">
        <div class="flex flex-wrap justify-end gap-2">
            @if ($category->trashed())
                @can('restore', $category)
                    <button type="button" wire:click="restore({{ $category->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                @endcan
            @else
                @can('update', $category)
                    <a href="{{ route('admin.product-categories.edit', $category) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                @endcan
                @can('delete', $category)
                    <button type="button" wire:click="delete({{ $category->id }})" wire:confirm="Hapus kategori {{ $category->name }}? Kategori dapat dipulihkan."
                            class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                @endcan
            @endif
        </div>
    </td>
</tr>
