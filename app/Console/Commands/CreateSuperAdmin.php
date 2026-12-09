<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first Super Admin without any password in code, seeders, logs or documentation (16:191-202).
 *
 * Interactive: the password is read from a hidden prompt (twice).
 * Non-interactive: pass --password-env=VAR_NAME; the password is read from that environment variable.
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'app:create-super-admin
        {--name= : Nama lengkap}
        {--email= : Email login}
        {--password-env= : Nama environment variable yang berisi password (untuk mode non-interaktif)}';

    protected $description = 'Membuat akun Super Admin pertama tanpa menyimpan password di kode atau log';

    public function handle(ActivityLogger $activityLogger): int
    {
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->first();
        if ($role === null) {
            $this->error('Role super_admin belum ada. Jalankan `php artisan db:seed` terlebih dahulu.');

            return self::FAILURE;
        }

        if ($role->users()->exists()) {
            $this->error('Super Admin sudah ada. Command ini hanya untuk akun pertama; kelola akun lain melalui panel admin.');

            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Nama lengkap'));
        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Email'))));

        $password = $this->resolvePassword();
        if ($password === null) {
            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'max:191'],
                'email' => ['required', 'email', 'max:191'],
                'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->error('Email tersebut sudah dipakai (termasuk akun yang dihapus).');

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($name, $email, $password, $role): User {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->roles()->attach($role);

            return $user;
        });

        $activityLogger->log('users.super_admin_created', $user, ['email' => $email], 'Akun Super Admin pertama dibuat via CLI');

        $this->info("Super Admin dibuat untuk {$email}. Password tidak ditampilkan.");

        return self::SUCCESS;
    }

    private function resolvePassword(): ?string
    {
        $variable = $this->option('password-env');

        if ($variable) {
            $value = getenv((string) $variable);
            if ($value === false || $value === '') {
                $this->error("Environment variable [{$variable}] kosong atau tidak ada.");

                return null;
            }

            return $value;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Mode non-interaktif memerlukan --password-env=NAMA_VARIABEL. Password tidak diterima sebagai argumen.');

            return null;
        }

        $password = (string) $this->secret('Password (minimal 12 karakter, huruf besar-kecil, angka, simbol)');
        $confirmation = (string) $this->secret('Ulangi password');

        if (! hash_equals($password, $confirmation)) {
            $this->error('Konfirmasi password tidak sama.');

            return null;
        }

        return $password;
    }
}
