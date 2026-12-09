<?php

namespace Database\Factories;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Permission>
 */
class PermissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $module = fake()->unique()->lexify('module_????');

        return [
            'slug' => $module.'.view',
            'name' => 'View '.$module,
            'description' => null,
            'is_active' => true,
        ];
    }
}
