<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AssignRolesToStaff
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  list<string>  $roleNames
     */
    public function handle(User $actor, User $staff, array $roleNames, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A reason of up to 1000 characters is required.'),
            ]);
        }

        if (count($roleNames) !== count(array_unique($roleNames))) {
            throw ValidationException::withMessages([
                'roles' => __('Each role may be selected only once.'),
            ]);
        }

        $actorId = $actor->getKey();
        $staffId = $staff->getKey();

        DB::transaction(function () use ($actorId, $staffId, $roleNames, $reason): void {
            Permission::query()
                ->where('name', 'identity.roles.assign')
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->firstOrFail();

            $actor = User::query()->lockForUpdate()->whereKey($actorId)->firstOrFail();
            $staff = User::query()->lockForUpdate()->whereKey($staffId)->firstOrFail();

            Gate::forUser($actor)->authorize('identity.roles.assign');
            $this->assertEligibleActor($actor);

            if ($actor->is($staff) || ! $staff->staffProfile()->exists()) {
                throw new AuthorizationException('Staff role changes are not allowed for this target.');
            }

            $roles = Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $roleNames)
                ->with('permissions')
                ->get();

            if ($roles->count() !== count($roleNames)) {
                throw ValidationException::withMessages([
                    'roles' => __('One or more selected roles are invalid.'),
                ]);
            }

            $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();
            $ungrantablePermissions = $roles
                ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
                ->unique()
                ->diff($actorPermissions);

            if ($ungrantablePermissions->isNotEmpty()) {
                throw new AuthorizationException('You cannot grant permissions you do not hold.');
            }

            $before = $staff->getRoleNames()->sort()->values()->all();
            $after = $roles->pluck('name')->sort()->values()->all();

            if ($before === $after) {
                return;
            }

            $willRetainRoleGrantPermission = $staff->permissions()
                ->where('name', 'identity.roles.assign')
                ->exists()
                || $roles->contains(
                    fn (Role $role) => $role->permissions->contains('name', 'identity.roles.assign'),
                );

            if (
                $this->hasRoleGrantPermission($staff)
                && ! $willRetainRoleGrantPermission
                && $this->activeRoleGrantorCount() <= 1
            ) {
                throw new AuthorizationException('The last active Super Admin cannot be removed.');
            }

            $staff->syncRoles($roles);
            $staff->increment('session_version');

            $this->auditLogger->record(
                $actor,
                'identity.staff.roles_updated',
                $staff,
                ['roles' => $before],
                ['roles' => $after],
                $reason,
            );
        });
    }

    private function assertEligibleActor(User $actor): void
    {
        if (! $actor->is_active || ! $actor->staffProfile()->exists()) {
            throw new AuthorizationException('An active staff account is required.');
        }

        if ($actor->can('security.mfa.required') && $actor->two_factor_confirmed_at === null) {
            throw new AuthorizationException('Two-factor authentication is required.');
        }
    }

    private function hasRoleGrantPermission(User $user): bool
    {
        return $user->getAllPermissions()->contains('name', 'identity.roles.assign');
    }

    private function activeRoleGrantorCount(): int
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('staffProfile')
            ->orderBy('id')
            ->lockForUpdate()
            ->with(['permissions', 'roles.permissions'])
            ->get()
            ->filter(fn (User $user) => $this->hasRoleGrantPermission($user))
            ->count();
    }
}
