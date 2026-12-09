<div class="max-w-4xl space-y-5">
    <x-admin.page-header title="Pengaturan" description="Nilai kosong tidak ditampilkan di website. Jangan menyimpan password atau kunci API di sini." />

    <x-admin.alert type="success" :message="$notice" />

    <nav class="flex flex-wrap gap-2" aria-label="Kelompok pengaturan">
        @foreach ($groups as $key => $groupDefinition)
            <button type="button" wire:click="$set('group', '{{ $key }}')" @class([
                'rounded-md border px-3 py-1.5 text-sm',
                'border-slate-900 bg-slate-900 text-white' => $group === $key,
                'border-slate-300 text-slate-700 hover:bg-slate-50' => $group !== $key,
            ]) aria-current="{{ $group === $key ? 'page' : 'false' }}">{{ $groupDefinition['label'] }}</button>
        @endforeach
    </nav>

    <form wire:submit="save" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" novalidate>
        <p class="text-sm text-slate-500">{{ $groups[$group]['description'] }}</p>
        @unless ($this->canManage)
            <p class="text-sm text-slate-500">Anda hanya dapat melihat pengaturan.</p>
        @endunless

        @foreach ($definitions as $key => $definition)
            <div wire:key="setting-{{ $key }}">
                @if ($definition['input'] === 'bool')
                    <label class="flex items-start gap-2 text-sm text-slate-700">
                        <input wire:model="values.{{ $key }}" type="checkbox" @disabled(! $this->canManage) class="mt-0.5 rounded border-slate-300">
                        <span>{{ $definition['label'] }}</span>
                    </label>
                @else
                    <label for="setting-{{ $key }}" class="block text-sm font-medium text-slate-700">
                        {{ $definition['label'] }}
                        @unless ($definition['public']) <span class="font-normal text-slate-500">(internal)</span> @endunless
                    </label>
                    @if ($definition['input'] === 'textarea')
                        <textarea wire:model="values.{{ $key }}" id="setting-{{ $key }}" rows="3" maxlength="{{ $definition['max'] ?? 1000 }}" @disabled(! $this->canManage)
                                  class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50"></textarea>
                    @else
                        <input wire:model="values.{{ $key }}" id="setting-{{ $key }}" @disabled(! $this->canManage)
                               type="{{ match ($definition['input']) { 'email' => 'email', 'url' => 'url', default => 'text' } }}"
                               maxlength="{{ $definition['max'] ?? ($definition['input'] === 'url' ? 2048 : 1000) }}"
                               class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm disabled:bg-slate-50">
                    @endif
                @endif
                @isset($definition['help']) <p class="mt-1 text-xs text-slate-500">{{ $definition['help'] }}</p> @endisset
                @error("values.{$key}") <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        @endforeach

        @if ($this->canManage)
            <div class="flex justify-end">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Simpan pengaturan</button>
            </div>
        @endif
    </form>
</div>
