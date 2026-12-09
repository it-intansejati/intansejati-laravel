<fieldset class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
    <legend class="px-1 text-sm font-semibold text-slate-800">SEO</legend>
    @if (! $this->canEditSeo)
        <p class="text-sm text-slate-500">Anda tidak memiliki izin <code>seo.update</code>; nilai SEO hanya dapat dilihat.</p>
    @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="seo_meta_title" class="block text-sm font-medium text-slate-700">Meta title</label>
            <input wire:model="seo_meta_title" id="seo_meta_title" type="text" maxlength="191" @disabled(! $this->canEditSeo)
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
            <p class="mt-1 text-xs text-slate-500">Kosongkan untuk memakai judul.</p>
            @error('seo_meta_title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="seo_robots" class="block text-sm font-medium text-slate-700">Robots</label>
            <select wire:model="seo_robots" id="seo_robots" @disabled(! $this->canEditSeo) class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                @foreach ($this::ROBOTS_OPTIONS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('seo_robots') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="seo_meta_description" class="block text-sm font-medium text-slate-700">Meta description</label>
            <textarea wire:model="seo_meta_description" id="seo_meta_description" rows="2" maxlength="500" @disabled(! $this->canEditSeo)
                      class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50"></textarea>
            @error('seo_meta_description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="seo_canonical_url" class="block text-sm font-medium text-slate-700">Canonical URL</label>
            <input wire:model="seo_canonical_url" id="seo_canonical_url" type="url" maxlength="2048" @disabled(! $this->canEditSeo) placeholder="Kosongkan untuk URL halaman ini"
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
            @error('seo_canonical_url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="seo_og_title" class="block text-sm font-medium text-slate-700">Judul Open Graph</label>
            <input wire:model="seo_og_title" id="seo_og_title" type="text" maxlength="191" @disabled(! $this->canEditSeo) placeholder="Kosongkan untuk memakai meta title"
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
            @error('seo_og_title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="seo_og_description" class="block text-sm font-medium text-slate-700">Deskripsi Open Graph</label>
            <input wire:model="seo_og_description" id="seo_og_description" type="text" maxlength="500" @disabled(! $this->canEditSeo) placeholder="Kosongkan untuk memakai meta description"
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
            @error('seo_og_description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            @include('livewire.admin.partials.media-field', ['property' => 'seo_og_image_id', 'label' => 'Gambar Open Graph', 'media' => $this->ogImage, 'editable' => $this->canEditSeo])
        </div>
    </div>
</fieldset>
