<?php

namespace App\Livewire\Admin\Auth;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Masuk Admin')]
class Login extends Component
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 60;

    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(ActivityLogger $activityLogger): void
    {
        $this->validate(
            [
                'email' => ['required', 'string', 'email', 'max:191'],
                'password' => ['required', 'string', 'max:255'],
            ],
            [
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'password.required' => 'Password wajib diisi.',
            ],
        );

        $this->ensureIsNotRateLimited();

        $credentials = ['email' => Str::lower(trim($this->email)), 'password' => $this->password, 'is_active' => true];

        if (! Auth::guard('web')->attempt($credentials, $this->remember)) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);
            $activityLogger->log('auth.login_failed', properties: ['email' => $credentials['email']]);
            $this->reset('password');

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun tidak aktif.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();
        $activityLogger->log('auth.login', $user, causer: $user);

        $this->redirectIntended(route('admin.dashboard', absolute: false));
    }

    public function render()
    {
        return view('livewire.admin.auth.login');
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'admin-login|'.Str::transliterate(Str::lower(trim($this->email))).'|'.request()->ip();
    }
}
