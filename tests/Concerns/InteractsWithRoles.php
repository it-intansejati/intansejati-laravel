<?php

namespace Tests\Concerns;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

trait InteractsWithRoles
{
    protected function seedRoles(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(string $roleSlug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::query()->where('slug', $roleSlug)->firstOrFail());

        return $user->fresh();
    }
}
