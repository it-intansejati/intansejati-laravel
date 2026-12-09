<?php

namespace Tests\Feature\Admin;

use App\Models\Rfq;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * RBAC + RFQ data scope (07:99-117, 17:21-31).
 */
class AuthorizationTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    #[Test]
    public function super_admin_passes_every_permission_gate(): void
    {
        $superAdmin = $this->userWithRole(Role::SUPER_ADMIN);

        foreach (['settings.manage', 'rfqs.export', 'roles.manage_permissions'] as $ability) {
            $this->assertTrue(Gate::forUser($superAdmin)->allows($ability), $ability);
        }
    }

    #[Test]
    public function inactive_users_have_no_permissions_even_as_super_admin(): void
    {
        $user = $this->userWithRole(Role::SUPER_ADMIN, ['is_active' => false]);

        $this->assertFalse(Gate::forUser($user)->allows('dashboard.view'));
        $this->assertFalse(Gate::forUser($user)->allows('viewAny', Rfq::class));
    }

    #[Test]
    public function content_roles_cannot_touch_rfqs(): void
    {
        foreach ([Role::CONTENT_EDITOR, Role::MARKETING, Role::VIEWER] as $role) {
            $user = $this->userWithRole($role);
            $this->assertFalse(Gate::forUser($user)->allows('viewAny', Rfq::class), $role);
            $this->assertSame(0, Rfq::query()->visibleTo($user)->count(), $role);
        }
    }

    #[Test]
    public function sales_sees_and_acts_only_on_assigned_rfqs(): void
    {
        $sales = $this->userWithRole(Role::SALES);
        $otherSales = $this->userWithRole(Role::SALES);
        $mine = Rfq::factory()->create(['assigned_user_id' => $sales->id]);
        $theirs = Rfq::factory()->create(['assigned_user_id' => $otherSales->id]);
        $unassigned = Rfq::factory()->create();

        $this->assertSame([$mine->id], Rfq::query()->visibleTo($sales)->pluck('id')->all());

        $gate = Gate::forUser($sales);
        $this->assertTrue($gate->allows('view', $mine));
        $this->assertTrue($gate->allows('updateStatus', $mine));
        $this->assertTrue($gate->allows('viewInternalNotes', $mine));

        foreach ([$theirs, $unassigned] as $rfq) {
            $this->assertFalse($gate->allows('view', $rfq));
            $this->assertFalse($gate->allows('updateStatus', $rfq));
            $this->assertFalse($gate->allows('viewInternalNotes', $rfq));
        }

        $this->assertFalse($gate->allows('downloadAttachment', $mine));
        $this->assertFalse($gate->allows('export', Rfq::class));
        $this->assertFalse($gate->allows('assign', $mine));
        $this->assertFalse($gate->allows('rfqs.view_all'));
    }

    #[Test]
    public function sales_manager_sees_all_rfqs_including_unassigned_and_can_assign_download_and_export(): void
    {
        $manager = $this->userWithRole(Role::SALES_MANAGER);
        $assigned = Rfq::factory()->create(['assigned_user_id' => $this->userWithRole(Role::SALES)->id]);
        $unassigned = Rfq::factory()->create();

        $this->assertEqualsCanonicalizing([$assigned->id, $unassigned->id], Rfq::query()->visibleTo($manager)->pluck('id')->all());

        $gate = Gate::forUser($manager);
        foreach ([$assigned, $unassigned] as $rfq) {
            $this->assertTrue($gate->allows('view', $rfq));
            $this->assertTrue($gate->allows('assign', $rfq));
            $this->assertTrue($gate->allows('updateStatus', $rfq));
            $this->assertTrue($gate->allows('viewInternalNotes', $rfq));
            $this->assertTrue($gate->allows('downloadAttachment', $rfq));
        }
        $this->assertTrue($gate->allows('export', Rfq::class));
    }

    #[Test]
    public function nobody_can_delete_an_rfq_through_crud(): void
    {
        $rfq = Rfq::factory()->create();

        foreach ([Role::SUPER_ADMIN, Role::ADMINISTRATOR, Role::SALES_MANAGER] as $role) {
            $user = $this->userWithRole($role);
            $this->assertFalse(Gate::forUser($user)->allows('delete', $rfq), $role);
            $this->assertFalse(Gate::forUser($user)->allows('forceDelete', $rfq), $role);
        }
    }

    #[Test]
    public function permissions_from_multiple_roles_are_combined_and_inactive_roles_are_ignored(): void
    {
        $user = $this->userWithRole(Role::CONTENT_EDITOR);
        $user->roles()->attach(Role::query()->where('slug', Role::SALES)->first());
        $user->forgetResolvedPermissions();

        $this->assertTrue($user->hasPermission('pages.update'));
        $this->assertTrue($user->hasPermission('rfqs.view'));

        Role::query()->where('slug', Role::SALES)->update(['is_active' => false]);
        $user->forgetResolvedPermissions();

        $this->assertFalse($user->hasPermission('rfqs.view'));
        $this->assertTrue($user->hasPermission('pages.update'));
    }

    #[Test]
    public function a_user_without_roles_has_no_permissions(): void
    {
        $user = User::factory()->create();

        $this->assertSame([], $user->permissionSlugs());
        $this->assertFalse(Gate::forUser($user)->allows('dashboard.view'));
    }
}
