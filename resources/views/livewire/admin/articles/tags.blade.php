<div class="max-w-4xl space-y-5">
    <x-admin.page-header title="Tag Artikel" description="Label bebas untuk mengelompokkan artikel lintas kategori.">
        <x-slot:actions>
            <a href="{{ route('admin.articles.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Artikel</a>
            @can('create', \App\Models\ArticleTag::class)
                @if ($editingId === null)
                    <button type="button" wire:click="create" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah tag</button>
                @endif
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    @if ($editingId !== null)
        <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-300 bg-white p-5 sm:p-6" novalidate>
            <h3 class="text-sm font-semibold text-slate-900">{{ $editingId === 0 ? 'Tag baru' : 'Ubah tag' }}</h3>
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
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Nama atau slug" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
        </label>
        <label class="flex items-end gap-2 text-sm text-slate-700">
            <input wire:model.live="trashed" type="checkbox" class="mb-2.5 rounded border-slate-300">
            <span class="mb-2">Tampilkan tag terhapus</span>
        </label>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->tags->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada tag{{ $search !== '' || $trashed ? ' yang cocok' : '' }}.</p>
        @else
            <ul class="divide-y divide-slate-100" role="list">
                @foreach ($this->tags as $tag)
                    <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm" wire:key="tag-{{ $tag->id }}">
                        <div>
                            <span class="font-medium text-slate-900">{{ $tag->name }}</span>
                            <span class="text-slate-500">· {{ $tag->slug }} · {{ $tag->articles_count }} artikel</span>
                            @if ($tag->trashed()) <span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span> @endif
                        </div>
                        <div class="flex gap-2">
                            @if ($tag->trashed())
                                @can('restore', $tag)
                                    <button type="button" wire:click="restore({{ $tag->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                @endcan
                            @else
                                @can('update', $tag)
                                    <button type="button" wire:click="edit({{ $tag->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</button>
                                @endcan
                                @can('delete', $tag)
                                    <button type="button" wire:click="delete({{ $tag->id }})" wire:confirm="Hapus tag {{ $tag->name }}? Tag dapat dipulihkan."
                                            class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                @endcan
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->tags->links() }}</div>
        @endif
    </div>
</div>
