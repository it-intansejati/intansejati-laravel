<div class="max-w-4xl space-y-5">
    <x-admin.page-header title="Partner Kami" description="Logo partner yang berjalan di beranda (di bawah section Manufaktur). Perubahan langsung tampil di website setelah disimpan.">
        <x-slot:actions>
            <a href="{{ route('home') }}#partner-kami" target="_blank" rel="noopener" class="rounded-md border border-slate-300 px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Lihat di beranda</a>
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

            <section class="space-y-3" aria-labelledby="logos-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="logos-heading" class="text-base font-semibold text-slate-900">Logo ({{ count($logos) }})</h2>
                        <p class="text-xs text-slate-500">Maksimal {{ \App\Services\HomePartners::MAX_LOGOS }} logo. Urutan di website mengikuti urutan di sini. Paling rapi memakai PNG/WebP berlatar transparan.</p>
                    </div>
                    <button type="button" wire:click="addLogo" @disabled(count($logos) >= \App\Services\HomePartners::MAX_LOGOS) class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm hover:bg-slate-50 disabled:opacity-40">+ Tambah logo</button>
                </div>
                @error('logos') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

                @if ($logos === [])
                    <p class="rounded-md border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-500">Belum ada logo. Section tidak ditampilkan di beranda selama tidak ada logo.</p>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($logos as $index => $logo)
                        @php($media = ($logo['media_id'] ?? null) ? $this->logoMedia->get($logo['media_id']) : null)
                        <div wire:key="logo-{{ $index }}" class="rounded-xl border border-slate-200 bg-white p-4">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-semibold text-slate-900">Logo {{ $loop->iteration }}</h3>
                                <div class="flex gap-1">
                                    <button type="button" wire:click="moveLogo({{ $index }}, 'up')" @disabled($loop->first) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Naikkan logo {{ $loop->iteration }}">↑</button>
                                    <button type="button" wire:click="moveLogo({{ $index }}, 'down')" @disabled($loop->last) class="rounded border border-slate-300 px-2 py-1 text-xs disabled:opacity-40" aria-label="Turunkan logo {{ $loop->iteration }}">↓</button>
                                    <button type="button" wire:click="removeLogo({{ $index }})" wire:confirm="Hapus logo {{ $loop->iteration }}? Perubahan baru berlaku setelah disimpan." class="rounded border border-red-300 px-2 py-1 text-xs text-red-700 hover:bg-red-50">Hapus</button>
                                </div>
                            </div>

                            <div class="mt-3 flex h-28 items-center justify-center overflow-hidden rounded-md border border-slate-200 bg-slate-50 p-3">
                                @if ($media)
                                    <img src="{{ $media->publicUrl() }}" alt="{{ $media->alt_text ?? '' }}" class="max-h-full max-w-full object-contain">
                                @elseif ($logo['media_id'] ?? null)
                                    <span class="px-2 text-center text-xs text-red-600">Logo tidak tersedia</span>
                                @else
                                    <span class="px-2 text-center text-xs text-slate-500">Belum ada logo</span>
                                @endif
                            </div>
                            <div wire:loading wire:target="logoUploads.{{ $index }}" class="mt-1 text-xs text-slate-500">Mengunggah…</div>
                            <div class="mt-2 flex flex-wrap gap-1">
                                @if ($this->canUpload)
                                    <label class="cursor-pointer rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">
                                        Upload
                                        <input wire:model="logoUploads.{{ $index }}" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                                    </label>
                                @endif
                                <button type="button" wire:click="openLogoPicker({{ $index }})" class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Pilih dari Media</button>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">JPG, PNG, atau WebP, maks. 5 MB.</p>
                            @error("logoUploads.{$index}") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @error("logos.{$index}.media_id") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                            <div class="mt-3">
                                <label for="logo-name-{{ $index }}" class="block text-xs font-medium text-slate-700">Nama partner <span class="font-normal text-slate-500">(opsional, untuk teks alternatif)</span></label>
                                <input wire:model="logos.{{ $index }}.name" id="logo-name-{{ $index }}" type="text" maxlength="100" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm">
                                @error("logos.{$index}.name") <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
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
