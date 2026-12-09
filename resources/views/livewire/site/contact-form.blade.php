<div>
    <h2 id="form-kontak" class="text-lg font-semibold text-slate-900">Kirim pesan</h2>

    @if ($sent)
        <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
            Terima kasih, pesan Anda sudah kami terima. Tim kami akan menghubungi Anda melalui email atau telepon yang Anda berikan.
        </div>
    @else
        @if ($errorMessage)
            <div class="mt-4 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $errorMessage }}</div>
        @endif

        <form wire:submit="submit" class="mt-4 space-y-4" novalidate>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="contact-name" class="block text-sm font-medium text-slate-700">Nama <span aria-hidden="true">*</span></label>
                    <input wire:model="name" id="contact-name" type="text" maxlength="191" autocomplete="name" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="contact-email" class="block text-sm font-medium text-slate-700">Email <span aria-hidden="true">*</span></label>
                    <input wire:model="email" id="contact-email" type="email" maxlength="191" autocomplete="email" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="contact-phone" class="block text-sm font-medium text-slate-700">Telepon</label>
                    <input wire:model="phone" id="contact-phone" type="tel" maxlength="50" autocomplete="tel" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="contact-subject" class="block text-sm font-medium text-slate-700">Subjek</label>
                    <input wire:model="subject" id="contact-subject" type="text" maxlength="191" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">
                    @error('subject') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="contact-message" class="block text-sm font-medium text-slate-700">Pesan <span aria-hidden="true">*</span></label>
                <textarea wire:model="message" id="contact-message" rows="5" maxlength="5000" required class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm"></textarea>
                @error('message') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="contact-website">Jangan diisi</label>
                <input wire:model="website" id="contact-website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input wire:model="consent" type="checkbox" class="mt-0.5 rounded border-slate-300">
                <span>Saya setuju data yang saya kirim digunakan untuk menanggapi pesan ini.</span>
            </label>
            @error('consent') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

            <button type="submit" class="rounded-md bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-700" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">Kirim pesan</span>
                <span wire:loading wire:target="submit">Mengirim…</span>
            </button>
        </form>
    @endif
</div>
