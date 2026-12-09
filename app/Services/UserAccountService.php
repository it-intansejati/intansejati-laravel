<?php

namespace App\Services;

use App\Exceptions\AccountRuleViolation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * User account changes with the business rules that apply to everyone, Super Admin included:
 * - only a Super Admin may grant or revoke the super_admin role;
 * - nobody may deactivate or delete their own account;
 * - the last active Super Admin cannot be deactivated, deleted or lose the role;
 * - password, role or status changes end the user's other sessions (10:10).
 */
class UserAccountService
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    /**
     * @param  array{name: string, email: string, password: string, is_active: bool}  $data
     * @param  list<int>  $roleIds
     */
    public function create(array $data, array $roleIds, User $actor): User
    {
        $this->assertRoleChangeAllowed($actor, null, [], $this->roleSlugs($roleIds));

        return DB::transaction(function () use ($data, $roleIds): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);
            $user->roles()->sync($roleIds);

            $this->activityLogger->log('users.created', $user, [
                'roles' => $this->roleSlugs($roleIds),
                'is_active' => $data['is_active'],
            ]);

            return $user;
        });
    }

    /**
     * @param  array{name: string, email: string, password: ?string, is_active: bool}  $data
     * @param  list<int>|null  $roleIds  null = roles are not changed
     */
    public function update(User $user, array $data, ?array $roleIds, User $actor): User
    {
        $oldSlugs = $user->roles()->pluck('slug')->all();
        $newSlugs = $roleIds === null ? $oldSlugs : $this->roleSlugs($roleIds);

        if ($roleIds !== null) {
            $this->assertRoleChangeAllowed($actor, $user, $oldSlugs, $newSlugs);
        }

        if (! $data['is_active'] && $user->is_active) {
            $this->assertCanDeactivateOrDelete($user, $actor);
        }

        return DB::transaction(function () use ($user, $data, $roleIds, $oldSlugs, $newSlugs): User {
            $user->fill([
                'name' => $data['name'],
                'email' => Str::lower(trim($data['email'])),
                'is_active' => $data['is_active'],
            ]);

            $passwordChanged = filled($data['password']);
            if ($passwordChanged) {
                $user->password = $data['password'];
            }

            $changed = array_keys($user->getDirty());
            $user->save();

            $rolesChanged = $roleIds !== null && $this->differs($oldSlugs, $newSlugs);
            if ($rolesChanged) {
                $user->roles()->sync($roleIds);
                $user->forgetResolvedPermissions();
            }

            $fields = array_values(array_diff($changed, ['password', 'updated_at', 'remember_token']));
            if ($fields !== [] || $passwordChanged) {
                $this->activityLogger->log('users.updated', $user, [
                    'fields' => $fields,
                    'password_changed' => $passwordChanged,
                ]);
            }

            if ($rolesChanged) {
                $this->activityLogger->log('users.roles_changed', $user, ['from' => $oldSlugs, 'to' => $newSlugs]);
            }

            if ($passwordChanged || $rolesChanged || ! $user->is_active) {
                $this->endOtherSessions($user);
            }

            return $user;
        });
    }

    public function setActive(User $user, bool $active, User $actor): void
    {
        if ($user->is_active === $active) {
            return;
        }

        if (! $active) {
            $this->assertCanDeactivateOrDelete($user, $actor);
        }

        DB::transaction(function () use ($user, $active): void {
            $user->forceFill(['is_active' => $active])->save();
            $this->activityLogger->log($active ? 'users.activated' : 'users.deactivated', $user);

            if (! $active) {
                $this->endOtherSessions($user);
            }
        });
    }

    public function delete(User $user, User $actor): void
    {
        $this->assertCanDeactivateOrDelete($user, $actor);

        DB::transaction(function () use ($user): void {
            $user->delete();
            $this->activityLogger->log('users.deleted', $user);
            $this->endOtherSessions($user);
        });
    }

    public function restore(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->restore();
            $this->activityLogger->log('users.restored', $user);
        });
    }

    private function assertCanDeactivateOrDelete(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new AccountRuleViolation('Anda tidak dapat menonaktifkan atau menghapus akun Anda sendiri.');
        }

        if ($user->isSuperAdmin() && $this->otherActiveSuperAdminCount($user) === 0) {
            throw new AccountRuleViolation('Super Admin aktif terakhir tidak dapat dinonaktifkan atau dihapus.');
        }
    }

    /**
     * @param  list<string>  $oldSlugs
     * @param  list<string>  $newSlugs
     */
    private function assertRoleChangeAllowed(User $actor, ?User $target, array $oldSlugs, array $newSlugs): void
    {
        $hadSuperAdmin = in_array(Role::SUPER_ADMIN, $oldSlugs, true);
        $hasSuperAdmin = in_array(Role::SUPER_ADMIN, $newSlugs, true);

        if ($hadSuperAdmin !== $hasSuperAdmin && ! $actor->isSuperAdmin()) {
            throw new AccountRuleViolation('Hanya Super Admin yang dapat memberi atau mencabut role Super Admin.');
        }

        if ($target !== null && $hadSuperAdmin && ! $hasSuperAdmin && $target->is_active && $this->otherActiveSuperAdminCount($target) === 0) {
            throw new AccountRuleViolation('Role Super Admin tidak dapat dicabut dari Super Admin aktif terakhir.');
        }
    }

    private function otherActiveSuperAdminCount(User $user): int
    {
        return User::query()
            ->whereKeyNot($user->getKey())
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('slug', Role::SUPER_ADMIN)->where('is_active', true))
            ->count();
    }

    /**
     * Ends the user's sessions on other devices and invalidates "remember me" cookies.
     * The current session is kept so an admin editing their own password stays logged in.
     */
    private function endOtherSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        if (! Schema::hasTable($table)) {
            return;
        }

        DB::table($table)
            ->where('user_id', $user->getKey())
            ->where('id', '!=', session()->getId())
            ->delete();
    }

    /**
     * @param  list<int>  $roleIds
     * @return list<string>
     */
    private function roleSlugs(array $roleIds): array
    {
        return Role::query()->whereKey($roleIds)->orderBy('slug')->pluck('slug')->all();
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function differs(array $a, array $b): bool
    {
        sort($a);
        sort($b);

        return $a !== $b;
    }
}
