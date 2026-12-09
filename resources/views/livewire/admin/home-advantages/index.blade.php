<div class="max-w-4xl space-y-5">
    <x-admin.page-header title="Card Unggulan" description="Section &quot;Keunggulan Layanan&quot; di beranda. Perubahan langsung tampil di website setelah disimpan.">
        <x-slot:actions>
            <a href="{{ route('home') }}#keunggulan-layanan" target="_blank" rel="noopener" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Lihat di beranda</a>
        </x-slot:actions>
    </x-admin.page-header>

    <x-admin.alert type="success" :message="$notice" />

    <form wire:submit="save" class="space-y-5" novalidate>
        <fieldset @disabled(! $this->canManage) class="space-y-5">
            @unless ($this->canManage)
                <p class="text-sm text-slate-500">Anda hanya dapat melihat isi section ini.</p>
            @endunless

            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                <div>
                    <label for="heading" class="block text-sm font-medium text-slate-700">Judul</label>
                    <input wire:model="heading" id="heading" type="text" maxlength="191" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('heading') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="subheading" class="block text-sm font-medium text-slate-700">Sub judul</label>
                    <textarea wire:model="subheading" id="subheading" rows="2" maxlength="500" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                    @error('subheading') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <section class="space-y-3" aria-labelledby="cards-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="cards-heading" class="text-base font-semibold text-slate-900">Card ({{ count($cards) }})</h2>
                        <p class="text-xs text-slate-500">Maksimal {{ \App\Services\HomeAdvantages::MAX_CARDS }} card. Nomor urut di website mengikuti urutan di sini. Card tanpa gambar memakai ikon bawaan.</p>
                    </div>
                    <button type="button" wire:click="addCard" @disabled(count($cards) >= \App\Services\HomeAdvantages::MAX_CARDS) class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm hover:bg-slate-50 disabled:opacity-40">+ Tambah card</button>
                </div>
                @error('cards') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                @if ($cards === [])
                    <p class="rounded-md border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">Belum ada card. Section tidak ditampilkan di beranda selama tidak ada card.</p>
                @endif

                @foreach ($cards as $index => $card)
                    @php($media = ($card['media_id'] ?? null) ? $this->cardMedia->get($card['media_id']) : null)
                    <div wire:key="card-{{ $index }}" class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-slate-900">Card {{ $loop->iteration }}</h3>
                            <div class="flex gap-1">
                                <button type="button" wire:click="moveCard({{ $index }}, 'up')" @disabled($loop->first) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Naikkan card {{ $loop->iteration }}">↑</button>
                                <button type="button" wire:click="moveCard({{ $index }}, 'down')" @disabled($loop->last) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Turunkan card {{ $loop->iteration }}">↓</button>
                                <button type="button" wire:click="removeCard({{ $index }})" wire:confirm="Hapus card {{ $loop->iteration }}? Perubahan baru berlaku setelah disimpan." class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-5 sm:grid-cols-[12rem_1fr]">
                            <div>
                                <p class="text-sm font-medium text-slate-700">Gambar card</p>
                                <div class="mt-1 flex aspect-[4/3] items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-50">
                                    @if ($media)
                                        <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" class="h-full w-full object-cover">
                                    @elseif ($card['media_id'] ?? null)
                                        <span class="px-2 text-center text-xs text-red-600">Gambar tidak tersedia</span>
                                    @else
                                        <span class="px-2 text-center text-xs text-slate-500">Belum ada gambar (memakai ikon)</span>
                                    @endif
                                </div>
                                <div wire:loading wire:target="cardUploads.{{ $index }}" class="mt-1 text-xs text-slate-500">Mengunggah…</div>
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @if ($this->canUpload)
                                        <label class="cursor-pointer rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">
                                            Upload
                                            <input wire:model="cardUploads.{{ $index }}" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                                        </label>
                                    @endif
                                    <button type="button" wire:click="openCardPicker({{ $index }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pilih dari Media</button>
                                    @if ($card['media_id'] ?? null)
                                        <button type="button" wire:click="clearCardImage({{ $index }})" class="rounded border border-slate-300 px-2 py-1 text-xs text-slate-600 hover:bg-slate-50">Lepas</button>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WebP, maks. 5 MB.</p>
                                @error("cardUploads.{$index}") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                @error("cards.{$index}.media_id") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label for="card-title-{{ $index }}" class="block text-sm font-medium text-slate-700">Judul card</label>
                                    <input wire:model="cards.{{ $index }}.title" id="card-title-{{ $index }}" type="text" maxlength="100" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                    @error("cards.{$index}.title") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="card-text-{{ $index }}" class="block text-sm font-medium text-slate-700">Isi card</label>
                                    <textarea wire:model="cards.{{ $index }}.text" id="card-text-{{ $index }}" rows="3" maxlength="500" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                                    @error("cards.{$index}.text") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>
        </fieldset>

        @if ($this->canManage)
            <div class="flex justify-end">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">Simpan</button>
            </div>
        @endif
    </form>

    @include('livewire.admin.partials.media-picker')
</div>
