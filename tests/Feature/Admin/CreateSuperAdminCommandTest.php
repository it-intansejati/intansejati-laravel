<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private const ENV = 'TEST_SUPER_ADMIN_PASSWORD';

    protected function tearDown(): void
    {
        putenv(self::ENV);

        parent::tearDown();
    }

    #[Test]
    public function it_fails_when_roles_are_not_seeded(): void
    {
        $this->artisan('app:create-super-admin', ['--name' => 'Admin', '--email' => 'admin@example.test'])
            ->expectsOutputToContain('db:seed')
            ->assertFailed();
    }

    #[Test]
    public function it_creates_the_first_super_admin_from_an_environment_variable_without_printing_it(): void
    {
        $this->seedRoles();
        putenv(self::ENV.'=Very-Strong-Pass-123!');

        $this->artisan('app:create-super-admin', [
            '--name' => 'Admin Utama',
            '--email' => 'Admin@Example.test',
            '--password-env' => self::ENV,
            '--no-interaction' => true,
        ])
            ->expectsOutputToContain('Password tidak ditampilkan')
            ->doesntExpectOutputToContain('Very-Strong-Pass-123!')
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin@example.test')->sole();
        $this->assertTrue(Hash::check('Very-Strong-Pass-123!', $user->password));
        $this->assertTrue($user->isSuperAdmin());
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'users.super_admin_created', 'subject_id' => $user->id]);
    }

    #[Test]
    public function it_refuses_a_weak_password(): void
    {
        $this->seedRoles();
        putenv(self::ENV.'=short');

        $this->artisan('app:create-super-admin', [
            '--name' => 'Admin', '--email' => 'admin@example.test', '--password-env' => self::ENV, '--no-interaction' => true,
        ])->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    #[Test]
    public function it_refuses_non_interactive_mode_without_password_env(): void
    {
        $this->seedRoles();

        $this->artisan('app:create-super-admin', ['--name' => 'Admin', '--email' => 'admin@example.test', '--no-interaction' => true])
            ->expectsOutputToContain('--password-env')
            ->assertFailed();
    }

    #[Test]
    public function it_refuses_when_a_super_admin_already_exists(): void
    {
        $this->seedRoles();
        $this->userWithRole(Role::SUPER_ADMIN);
        putenv(self::ENV.'=Very-Strong-Pass-123!');

        $this->artisan('app:create-super-admin', [
            '--name' => 'Second', '--email' => 'second@example.test', '--password-env' => self::ENV, '--no-interaction' => true,
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'second@example.test']);
    }
}
