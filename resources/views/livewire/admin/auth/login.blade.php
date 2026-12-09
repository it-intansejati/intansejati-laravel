<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-xl font-semibold text-slate-900">Masuk ke panel admin</h1>
    <p class="mt-1 text-sm text-slate-500">Gunakan akun yang diberikan administrator.</p>

    @if (session('status'))
        <div class="mt-4 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-800" role="status">{{ session('status') }}</div>
    @endif

    <form wire:submit="login" class="mt-6 space-y-4" novalidate>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input wire:model="email" id="email" type="email" autocomplete="username" autofocus required
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-300"
                   aria-describedby="email-error">
            @error('email')
                <p id="email-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input wire:model="password" id="password" type="password" autocomplete="current-password" required
                   class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-300"
                   aria-describedby="password-error">
            @error('password')
                <p id="password-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input wire:model="remember" type="checkbox" class="rounded border-slate-300">
            Ingat saya
        </label>

        <button type="submit"
                class="flex w-full items-center justify-center rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 disabled:opacity-60"
                wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memproses…</span>
        </button>
    </form>
</div>
