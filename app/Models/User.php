<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Permission slugs resolved once per model instance.
     *
     * @var list<string>|null
     */
    private ?array $resolvedPermissionSlugs = null;

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function hasRole(string $roleSlug): bool
    {
        return $this->roles->contains(fn (Role $role): bool => $role->is_active && $role->slug === $roleSlug);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    /**
     * Inactive users have no permissions. Super Admin bypasses permission checks
     * (07:14), but never authentication, validation or business rules.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permissionSlug, $this->permissionSlugs(), true);
    }

    /**
     * @return list<string>
     */
    public function permissionSlugs(): array
    {
        if ($this->resolvedPermissionSlugs !== null) {
            return $this->resolvedPermissionSlugs;
        }

        $this->loadMissing('roles.permissions');

        return $this->resolvedPermissionSlugs = $this->roles
            ->filter(fn (Role $role): bool => $role->is_active)
            ->flatMap(fn (Role $role) => $role->permissions->where('is_active', true)->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    public function forgetResolvedPermissions(): void
    {
        $this->resolvedPermissionSlugs = null;
        $this->unsetRelation('roles');
    }

    /**
     * @return HasMany<Rfq, $this>
     */
    public function assignedRfqs(): HasMany
    {
        return $this->hasMany(Rfq::class, 'assigned_user_id');
    }

    /**
     * @return HasMany<RfqActivity, $this>
     */
    public function rfqActivities(): HasMany
    {
        return $this->hasMany(RfqActivity::class);
    }

    /**
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'causer_id');
    }
}
