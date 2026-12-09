<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

/**
 * Syncs the default permission set of each role. Running it again restores the defaults.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionIds = Permission::query()->pluck('id', 'slug');

        foreach (PermissionCatalog::rolePermissions() as $roleSlug => $permissionSlugs) {
            $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

            $role->permissions()->sync(
                collect($permissionSlugs)->map(fn (string $slug): int => $permissionIds[$slug])->all()
            );
        }
    }
}
