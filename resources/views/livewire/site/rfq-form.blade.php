<div>
    @if ($errorMessage)
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errorMessage }}</div>
    @endif

    <form wire:submit="submit" class="space-y-8" novalidate>
        <fieldset class="space-y-4">
            <legend class="text-lg font-semibold text-slate-900">Data pemohon</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="rfq-company" class="block text-sm font-medium text-slate-700">Nama perusahaan <span aria-hidden="true">*</span></label>
                    <input wire:model="company_name" id="rfq-company" type="text" maxlength="191" autocomplete="organization" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('company_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rfq-contact" class="block text-sm font-medium text-slate-700">Nama kontak <span aria-hidden="true">*</span></label>
                    <input wire:model="contact_name" id="rfq-contact" type="text" maxlength="191" autocomplete="name" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('contact_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rfq-email" class="block text-sm font-medium text-slate-700">Email <span aria-hidden="true">*</span></label>
                    <input wire:model="email" id="rfq-email" type="email" maxlength="191" autocomplete="email" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rfq-phone" class="block text-sm font-medium text-slate-700">Telepon <span aria-hidden="true">*</span></label>
                    <input wire:model="phone" id="rfq-phone" type="tel" maxlength="50" autocomplete="tel" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="rfq-country" class="block text-sm font-medium text-slate-700">Negara</label>
                    <input wire:model="country" id="rfq-country" type="text" maxlength="191" autocomplete="country-name" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('country') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-lg font-semibold text-slate-900">Produk yang diminta</legend>
            @error('items') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            @foreach ($items as $index => $item)
                <div class="space-y-3 rounded-xl border border-slate-200 p-4" wire:key="rfq-item-{{ $index }}">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-700">Item {{ $index + 1 }}</p>
                        @if (count($items) > 1)
                            <button type="button" wire:click="removeItem({{ $index }})" class="text-sm text-red-700 hover:underline">Hapus item</button>
                        @endif
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="rfq-item-{{ $index }}-product" class="block text-sm text-slate-700">Pilih produk</label>
                            <select wire:model.live="items.{{ $index }}.product_id" id="rfq-item-{{ $index }}-product" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                <option value="">— Produk lain (tulis di samping) —</option>
                                @foreach ($this->productOptions as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                            @error("items.{$index}.product_id") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        @if (($item['product_id'] ?? '') === '')
                            <div>
                                <label for="rfq-item-{{ $index }}-name" class="block text-sm text-slate-700">Nama produk / kebutuhan</label>
                                <input wire:model="items.{{ $index }}.product_name" id="rfq-item-{{ $index }}-name" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                                @error("items.{$index}.product_name") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        @endif
                        <div>
                            <label for="rfq-item-{{ $index }}-qty" class="block text-sm text-slate-700">Jumlah <span aria-hidden="true">*</span></label>
                            <input wire:model="items.{{ $index }}.quantity" id="rfq-item-{{ $index }}-qty" type="number" min="0" step="any" inputmode="decimal" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            @error("items.{$index}.quantity") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="rfq-item-{{ $index }}-unit" class="block text-sm text-slate-700">Satuan</label>
                            <input wire:model="items.{{ $index }}.unit" id="rfq-item-{{ $index }}-unit" type="text" maxlength="50" placeholder="pcs, eksemplar, rim…" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            @error("items.{$index}.unit") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="rfq-item-{{ $index }}-date" class="block text-sm text-slate-700">Target selesai</label>
                            <input wire:model="items.{{ $index }}.target_date" id="rfq-item-{{ $index }}-date" type="date" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                            @error("items.{$index}.target_date") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            @endforeach
            @if (count($items) < $maxItems)
                <button type="button" wire:click="addItem" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">+ Tambah item</button>
            @endif
        </fieldset>

        <fieldset class="space-y-4">
            <legend class="text-lg font-semibold text-slate-900">Keterangan tambahan</legend>
            <div>
                <label for="rfq-message" class="block text-sm font-medium text-slate-700">Pesan atau spesifikasi kebutuhan</label>
                <textarea wire:model="message" id="rfq-message" rows="5" maxlength="5000" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="rfq-attachments" class="block text-sm font-medium text-slate-700">Lampiran (opsional)</label>
                <input wire:model="attachments" id="rfq-attachments" type="file" multiple class="mt-1 block w-full text-sm">
                <p class="mt-1 text-xs text-slate-500">{{ $allowedTypes }}; maksimal {{ $maxMegabytes }} MB per file, {{ $maxFiles }} file.</p>
                <p wire:loading wire:target="attachments" class="mt-1 text-xs text-slate-500">Mengunggah…</p>
                @error('attachments') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @foreach ($attachments as $index => $file)
                    <div class="mt-2 flex items-center justify-between rounded border border-slate-200 px-3 py-1.5 text-sm" wire:key="attachment-{{ $index }}">
                        <span class="truncate">{{ $file->getClientOriginalName() }}</span>
                        <button type="button" wire:click="removeAttachment({{ $index }})" class="text-red-700 hover:underline">Hapus</button>
                    </div>
                    @error("attachments.{$index}") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @endforeach
            </div>
        </fieldset>

        <div class="absolute -left-[9999px]" aria-hidden="true">
            <label for="rfq-website">Jangan diisi</label>
            <input wire:model="website" id="rfq-website" type="text" tabindex="-1" autocomplete="off">
        </div>

        <div class="space-y-2">
            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input wire:model="consent" type="checkbox" class="mt-0.5 rounded border-slate-300">
                <span>Saya setuju data yang saya kirim digunakan untuk memproses permintaan penawaran ini.</span>
            </label>
            @error('consent') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="rounded-md bg-slate-900 px-6 py-3 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="submit">Kirim permintaan penawaran</span>
            <span wire:loading wire:target="submit">Mengirim…</span>
        </button>
    </form>
</div>
