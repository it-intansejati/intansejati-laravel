<div class="space-y-5">
    <x-admin.page-header title="Artikel" description="Berita dan artikel perusahaan.">
        <x-slot:actions>
            <a href="{{ route('admin.articles.categories') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Kategori</a>
            <a href="{{ route('admin.articles.tags') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Tag</a>
            @can('create', \App\Models\Article::class)
                <a href="{{ route('admin.articles.create') }}" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tambah artikel</a>
            @endcan
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />
    <x-admin.alert type="error" :message="$errorMessage" />

    <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-3">
        <label class="text-sm">
            <span class="text-slate-600">Cari</span>
            <input wire:model.live.debounce.400ms="search" type="search" placeholder="Judul atau slug" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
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
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        @if ($this->articles->isEmpty())
            <p class="p-8 text-center text-sm text-slate-500">Belum ada artikel{{ $search !== '' || $status !== '' || $category !== '' ? ' yang cocok dengan filter' : '' }}.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Judul</th>
                            <th scope="col" class="px-4 py-3">Kategori</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Diperbarui</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($this->articles as $article)
                            <tr wire:key="article-{{ $article->id }}">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $article->title }}</div>
                                    <div class="text-slate-500">/berita/{{ $article->slug }}@if ($article->author) · {{ $article->author->name }}@endif</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $article->category?->name ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    @if ($article->trashed())
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs text-slate-700">Terhapus</span>
                                    @else
                                        <span @class([
                                            'rounded-full px-2 py-0.5 text-xs',
                                            'bg-emerald-100 text-emerald-800' => $article->status === \App\Enums\PublicationStatus::Published,
                                            'bg-slate-100 text-slate-700' => $article->status === \App\Enums\PublicationStatus::Draft,
                                            'bg-amber-100 text-amber-800' => $article->status === \App\Enums\PublicationStatus::Archived,
                                        ])>{{ $article->status->label() }}</span>
                                        @if ($article->status === \App\Enums\PublicationStatus::Published && $article->published_at?->isFuture())
                                            <span class="ml-1 text-xs text-slate-500">terjadwal</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $article->updated_at?->timezone(config('app.business_timezone'))->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if ($article->trashed())
                                            @can('restore', $article)
                                                <button type="button" wire:click="restore({{ $article->id }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pulihkan</button>
                                            @endcan
                                        @else
                                            @can('update', $article)
                                                <a href="{{ route('admin.articles.edit', $article) }}" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Ubah</a>
                                            @endcan
                                            @can('delete', $article)
                                                <button type="button" wire:click="delete({{ $article->id }})" wire:confirm="Hapus artikel {{ $article->title }}? Artikel dapat dipulihkan."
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
            <div class="border-t border-slate-200 px-4 py-3">{{ $this->articles->links() }}</div>
        @endif
    </div>
</div>
