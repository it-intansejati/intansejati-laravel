<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

/**
 * Seeds the seven final roles (07:12-20). Idempotent: keyed on slug.
 */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::roles() as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
    }
}
