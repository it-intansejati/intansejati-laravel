<?php

namespace Tests\Feature\Database;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    #[Test]
    public function it_seeds_the_seven_final_roles(): void
    {
        $this->assertSame(
            ['administrator', 'content_editor', 'marketing', 'sales', 'sales_manager', 'super_admin', 'viewer'],
            Role::query()->orderBy('slug')->pluck('slug')->all(),
        );
    }

    #[Test]
    public function it_seeds_all_71_permissions_from_document_07(): void
    {
        $this->assertSame(71, Permission::count());
        $this->assertSame(
            ['rfqs.assign', 'rfqs.download_attachment', 'rfqs.export', 'rfqs.update_status', 'rfqs.view', 'rfqs.view_all', 'rfqs.view_internal'],
            Permission::query()->where('slug', 'like', 'rfqs.%')->orderBy('slug')->pluck('slug')->all(),
        );
    }

    #[Test]
    public function sales_only_gets_assigned_scope_permissions(): void
    {
        $this->assertSame(
            ['dashboard.view', 'rfqs.update_status', 'rfqs.view', 'rfqs.view_internal'],
            $this->permissionsOf(Role::SALES),
        );
    }

    #[Test]
    public function sales_manager_gets_all_seven_rfq_permissions(): void
    {
        $this->assertSame(
            ['dashboard.view', 'rfqs.assign', 'rfqs.download_attachment', 'rfqs.export', 'rfqs.update_status', 'rfqs.view', 'rfqs.view_all', 'rfqs.view_internal'],
            $this->permissionsOf(Role::SALES_MANAGER),
        );
    }

    #[Test]
    public function content_roles_and_viewer_have_no_rfq_permissions(): void
    {
        foreach ([Role::CONTENT_EDITOR, Role::MARKETING, Role::VIEWER] as $role) {
            $rfqPermissions = array_filter($this->permissionsOf($role), fn (string $slug): bool => str_starts_with($slug, 'rfqs.'));
            $this->assertSame([], $rfqPermissions, $role);
        }

        $this->assertSame(['dashboard.view'], $this->permissionsOf(Role::VIEWER));
    }

    #[Test]
    public function seeding_twice_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(7, Role::count());
        $this->assertSame(71, Permission::count());
        $this->assertCount(count(PermissionCatalog::rolePermissions()[Role::SALES]), $this->permissionsOf(Role::SALES));
    }

    /**
     * @return list<string>
     */
    private function permissionsOf(string $roleSlug): array
    {
        return Role::query()->where('slug', $roleSlug)->firstOrFail()
            ->permissions()->orderBy('slug')->pluck('slug')->all();
    }
}
