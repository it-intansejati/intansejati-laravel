<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Roles\Permissions;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    private function role(string $slug): Role
    {
        return Role::query()->where('slug', $slug)->firstOrFail();
    }

    #[Test]
    public function role_pages_require_roles_view(): void
    {
        $this->actingAs($this->userWithRole(Role::ADMINISTRATOR))->get(route('admin.roles.index'))->assertOk()->assertSee('Sales Manager');
        $this->actingAs($this->userWithRole(Role::MARKETING))->get(route('admin.roles.index'))->assertForbidden();
    }

    #[Test]
    public function an_administrator_can_change_sales_permissions_and_it_is_logged(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);
        $sales = $this->role(Role::SALES);

        Livewire::actingAs($admin)->test(Permissions::class, ['role' => $sales])
            ->set('selected', [...PermissionCatalog::rolePermissions()[Role::SALES], 'rfqs.download_attachment'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.roles.index'));

        $this->assertTrue($sales->permissions()->where('slug', 'rfqs.download_attachment')->exists());
        $log = ActivityLog::query()->where('action', 'roles.permissions_changed')->sole();
        $this->assertSame(['added' => ['rfqs.download_attachment'], 'removed' => []], $log->properties);
    }

    #[Test]
    public function reset_to_default_restores_the_catalog_permissions(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);

        Livewire::actingAs($admin)->test(Permissions::class, ['role' => $this->role(Role::SALES)])
            ->set('selected', ['dashboard.view'])
            ->assertSet('differsFromDefault', true)
            ->call('resetToDefault')
            ->assertSet('selected', PermissionCatalog::rolePermissions()[Role::SALES]);
    }

    #[Test]
    public function nobody_but_a_super_admin_can_edit_a_role_they_hold(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);

        Livewire::actingAs($admin)->test(Permissions::class, ['role' => $this->role(Role::ADMINISTRATOR)])
            ->assertSet('canEdit', false)
            ->call('save')
            ->assertForbidden();

        $superAdmin = $this->userWithRole(Role::SUPER_ADMIN);
        Livewire::actingAs($superAdmin)->test(Permissions::class, ['role' => $this->role(Role::ADMINISTRATOR)])
            ->assertSet('canEdit', true);
    }

    #[Test]
    public function the_super_admin_role_is_never_editable(): void
    {
        $superAdmin = $this->userWithRole(Role::SUPER_ADMIN);

        Livewire::actingAs($superAdmin)->test(Permissions::class, ['role' => $this->role(Role::SUPER_ADMIN)])
            ->assertSet('canEdit', false)
            ->call('save')
            ->assertForbidden();
    }

    #[Test]
    public function unknown_permission_slugs_are_rejected(): void
    {
        $admin = $this->userWithRole(Role::ADMINISTRATOR);

        Livewire::actingAs($admin)->test(Permissions::class, ['role' => $this->role(Role::VIEWER)])
            ->set('selected', ['dashboard.view', 'evil.permission'])
            ->call('save')
            ->assertHasErrors('selected.1');
    }
}
