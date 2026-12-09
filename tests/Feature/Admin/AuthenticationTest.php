<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Auth\Login;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function guests_see_the_login_page_and_are_redirected_from_the_admin_area(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSeeLivewire(Login::class);
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    #[Test]
    public function an_active_user_can_log_in(): void
    {
        $user = $this->userWithRole(Role::VIEWER, ['email' => 'viewer@example.test', 'password' => 'Secret-Password-1']);

        Livewire::test(Login::class)
            ->set('email', 'Viewer@Example.test')
            ->set('password', 'Secret-Password-1')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'causer_id' => $user->id]);
    }

    #[Test]
    public function wrong_password_is_rejected_and_logged_without_the_password(): void
    {
        $this->userWithRole(Role::VIEWER, ['email' => 'viewer@example.test', 'password' => 'Secret-Password-1']);

        Livewire::test(Login::class)
            ->set('email', 'viewer@example.test')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors('email')
            ->assertSet('password', '');

        $this->assertGuest();
        $log = ActivityLog::query()->where('action', 'auth.login_failed')->sole();
        $this->assertSame(['email' => 'viewer@example.test'], $log->properties);
        $this->assertStringNotContainsString('wrong-password', json_encode($log->toArray()));
    }

    #[Test]
    public function inactive_and_soft_deleted_users_cannot_log_in(): void
    {
        $this->userWithRole(Role::VIEWER, ['email' => 'inactive@example.test', 'password' => 'Secret-Password-1', 'is_active' => false]);
        $deleted = $this->userWithRole(Role::VIEWER, ['email' => 'deleted@example.test', 'password' => 'Secret-Password-1']);
        $deleted->delete();

        foreach (['inactive@example.test', 'deleted@example.test'] as $email) {
            Livewire::test(Login::class)
                ->set('email', $email)
                ->set('password', 'Secret-Password-1')
                ->call('login')
                ->assertHasErrors('email');
        }

        $this->assertGuest();
    }

    #[Test]
    public function login_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->userWithRole(Role::VIEWER, ['email' => 'viewer@example.test', 'password' => 'Secret-Password-1']);

        for ($attempt = 0; $attempt < Login::MAX_ATTEMPTS; $attempt++) {
            Livewire::test(Login::class)->set('email', 'viewer@example.test')->set('password', 'bad')->call('login');
        }

        Livewire::test(Login::class)
            ->set('email', 'viewer@example.test')
            ->set('password', 'Secret-Password-1')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function logout_ends_the_session_and_is_logged(): void
    {
        $user = $this->userWithRole(Role::VIEWER);

        $this->actingAs($user)->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.logout', 'causer_id' => $user->id]);
    }

    #[Test]
    public function logout_requires_post(): void
    {
        $user = $this->userWithRole(Role::VIEWER);

        // The public fallback route answers unmatched GETs with 404 (it used to be 405); either way GET never logs out.
        $this->actingAs($user)->get('/admin/logout')->assertNotFound();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'auth.logout']);
    }

    #[Test]
    public function authenticated_users_are_redirected_away_from_login(): void
    {
        $this->actingAs($this->userWithRole(Role::VIEWER))
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    #[Test]
    public function a_user_deactivated_during_a_session_is_logged_out(): void
    {
        $user = $this->userWithRole(Role::VIEWER);
        $this->actingAs($user);
        $user->forceFill(['is_active' => false])->save();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    #[Test]
    public function every_seeded_role_can_open_the_dashboard_but_a_user_without_role_cannot(): void
    {
        foreach ([Role::SUPER_ADMIN, Role::ADMINISTRATOR, Role::CONTENT_EDITOR, Role::MARKETING, Role::SALES_MANAGER, Role::SALES, Role::VIEWER] as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('admin.dashboard'))->assertOk();
        }

        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    #[Test]
    public function admin_responses_carry_security_headers(): void
    {
        $this->get(route('admin.login'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
