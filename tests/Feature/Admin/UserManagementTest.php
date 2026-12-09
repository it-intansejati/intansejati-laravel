<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Users\Form;
use App\Livewire\Admin\Users\Index;
use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private const STRONG_PASSWORD = 'Strong-Pass-2026!';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function only_users_with_users_view_can_open_the_list(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMINISTRATOR))->get(route('admin.users.index'))->assertOk();
        $this->actingAs($this->userWithRole(Role::SALES))->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->userWithRole(Role::CONTENT_EDITOR))->get(route('admin.users.create'))->assertForbidden();
    }

    #[Test]
    public function all_user_and_role_pages_render_for_an_administrator(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $target = $this->userWithRole(Role::SALES, ['name' => 'Target Render']);

        $this->actingAs($admin);
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Target Render')->assertSee('Tambah pengguna');
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Tambah pengguna');
        $this->get(route('admin.users.edit', $target))->assertOk()->assertSee('Target Render', false);
        $this->get(route('admin.roles.permissions', Role::query()->where('slug', Role::SALES)->first()))->assertOk()->assertSee('rfqs.view');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Pengguna')->assertSee('Role &amp; Permission', false);
    }

    #[Test]
    public function the_list_can_be_searched_and_filtered(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR, ['name' => 'Admin Satu']);
        $this->userWithRole(Role::SALES, ['name' => 'Budi Sales', 'email' => 'budi@example.test']);
        $this->userWithRole(Role::VIEWER, ['name' => 'Citra Viewer', 'is_active' => false]);

        Livewire::actingAs($admin)->test(Index::class)
            ->set('search', 'budi')
            ->assertSee('Budi Sales')->assertDontSee('Citra Viewer')
            ->set('search', '')
            ->set('status', 'inactive')
            ->assertSee('Citra Viewer')->assertDontSee('Budi Sales')
            ->set('status', '')
            ->set('role', Role::SALES)
            ->assertSee('Budi Sales')->assertDontSee('Citra Viewer');
    }

    #[Test]
    public function an_administrator_can_create_a_user_with_roles(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $salesRole = Role::query()->where('slug', Role::SALES)->first();

        Livewire::actingAs($admin)->test(Form::class)
            ->set('name', 'Sales Baru')
            ->set('email', 'Sales.Baru@Example.test')
            ->set('password', self::STRONG_PASSWORD)
            ->set('password_confirmation', self::STRONG_PASSWORD)
            ->set('roleIds', [$salesRole->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'sales.baru@example.test')->sole();
        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $user->password));
        $this->assertTrue($user->hasRole(Role::SALES));
        $this->assertDatabaseHas('activity_logs', ['action' => 'users.created', 'subject_id' => $user->id, 'causer_id' => $admin->id]);
    }

    #[Test]
    public function weak_passwords_and_duplicate_emails_are_rejected(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $deleted = User::factory()->create(['email' => 'taken@example.test']);
        $deleted->delete();

        Livewire::actingAs($admin)->test(Form::class)
            ->set('name', 'X')
            ->set('email', 'taken@example.test')
            ->set('password', 'weakpass')
            ->set('password_confirmation', 'weakpass')
            ->call('save')
            ->assertHasErrors(['email' => 'unique', 'password']);
    }

    #[Test]
    public function an_administrator_cannot_grant_super_admin_but_a_super_admin_can(): void
    {
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN)->first();
        $form = fn (User $actor) => Livewire::actingAs($actor)->test(Form::class)
            ->set('name', 'Calon')
            ->set('email', 'calon'.$actor->id.'@example.test')
            ->set('password', self::STRONG_PASSWORD)
            ->set('password_confirmation', self::STRONG_PASSWORD)
            ->set('roleIds', [$superRole->id])
            ->call('save');

        $form($this->userWithRole(Role::ADMINISTRATOR))->assertSet('errorMessage', 'Hanya Super Admin yang dapat memberi atau mencabut role Super Admin.');
        $this->assertSame(0, $superRole->users()->count());

        $form($this->userWithRole(Role::SUPER_ADMIN))->assertHasNoErrors()->assertRedirect(route('admin.users.index'));
        $this->assertSame(2, $superRole->users()->count());
    }

    #[Test]
    public function an_administrator_cannot_edit_or_delete_a_super_admin(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $superAdmin = $this->userWithRole(Role::SUPER_ADMIN);

        $this->actingAs($admin)->get(route('admin.users.edit', $superAdmin))->assertForbidden();

        Livewire::actingAs($admin)->test(Index::class)->call('delete', $superAdmin->id)->assertForbidden();
        $this->assertNotSoftDeleted($superAdmin);
    }

    #[Test]
    public function changing_password_or_roles_ends_the_users_other_sessions(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $target = $this->userWithRole(Role::SALES);
        DB::table('sessions')->insert(['id' => 'target-session', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()]);

        Livewire::actingAs($admin)->test(Form::class, ['user' => $target])
            ->set('password', self::STRONG_PASSWORD)
            ->set('password_confirmation', self::STRONG_PASSWORD)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'users.updated', 'subject_id' => $target->id]);
        $this->assertStringNotContainsString(self::STRONG_PASSWORD, (string) DB::table('activity_logs')->pluck('properties')->implode(' '));
    }

    #[Test]
    public function role_changes_are_logged_with_before_and_after(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $target = $this->userWithRole(Role::SALES);
        $managerRole = Role::query()->where('slug', Role::SALES_MANAGER)->first();

        Livewire::actingAs($admin)->test(Form::class, ['user' => $target])
            ->set('roleIds', [$managerRole->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($target->fresh()->hasRole(Role::SALES_MANAGER));
        $this->assertFalse($target->fresh()->hasRole(Role::SALES));
        $log = ActivityLog::query()->where('action', 'users.roles_changed')->sole();
        $this->assertSame(['from' => ['sales'], 'to' => ['sales_manager']], $log->properties);
    }

    #[Test]
    public function users_cannot_deactivate_or_delete_themselves(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);

        Livewire::actingAs($admin)->test(Index::class)
            ->call('deactivate', $admin->id)
            ->assertSet('errorMessage', 'Anda tidak dapat menonaktifkan atau menghapus akun Anda sendiri.');

        Livewire::actingAs($admin)->test(Index::class)->call('delete', $admin->id)->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    #[Test]
    public function the_last_active_super_admin_cannot_be_deactivated_or_lose_the_role(): void
    {
        $actor = $this->userWithRole(Role::SUPER_ADMIN);
        $secondSuperAdmin = $this->userWithRole(Role::SUPER_ADMIN);

        // Two active Super Admins: deactivating the other one is allowed.
        Livewire::actingAs($actor)->test(Index::class)->call('deactivate', $secondSuperAdmin->id)->assertSet('errorMessage', null);
        $this->assertFalse($secondSuperAdmin->fresh()->is_active);

        // Now the actor is the last active Super Admin and cannot drop the role.

        Livewire::actingAs($actor)->test(Form::class, ['user' => $actor])
            ->set('roleIds', [Role::query()->where('slug', Role::ADMINISTRATOR)->value('id')])
            ->call('save')
            ->assertSet('errorMessage', 'Role Super Admin tidak dapat dicabut dari Super Admin aktif terakhir.');

        $this->assertTrue($actor->fresh()->isSuperAdmin());
    }

    #[Test]
    public function deleted_users_can_be_restored(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $target = $this->userWithRole(Role::VIEWER);

        Livewire::actingAs($admin)->test(Index::class)->call('delete', $target->id)->assertSet('errorMessage', null);
        $this->assertSoftDeleted($target);
        $this->actingAs($admin)->get(route('admin.users.edit', $target->id))->assertNotFound();

        Livewire::actingAs($admin)->test(Index::class)->set('status', 'trashed')->assertSee($target->email)->call('restore', $target->id);
        $this->assertNotSoftDeleted($target);
        $this->assertDatabaseHas('activity_logs', ['action' => 'users.restored', 'subject_id' => $target->id]);
    }

    #[Test]
    public function users_without_manage_roles_cannot_change_roles(): void
    {
        $actor = $this->userWithRole(Role::ADMINISTRATOR);
        $administratorRole = Role::query()->where('slug', Role::ADMINISTRATOR)->first();
        $administratorRole->permissions()->detach(Permission::query()->where('slug', 'users.manage_roles')->value('id'));
        $actor->forgetResolvedPermissions();
        $target = $this->userWithRole(Role::VIEWER);

        Livewire::actingAs($actor)->test(Form::class, ['user' => $target])
            ->set('roleIds', [Role::query()->where('slug', Role::SALES_MANAGER)->value('id')])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue($target->fresh()->hasRole(Role::VIEWER));
        $this->assertFalse($target->fresh()->hasRole(Role::SALES_MANAGER));
    }
}
