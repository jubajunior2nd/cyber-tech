<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;

class SetStaffAccountStatus
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(User $actor, User $staff, bool $isActive, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A reason of up to 1000 characters is required.'),
            ]);
        }

        $actorId = $actor->getKey();
        $staffId = $staff->getKey();

        DB::transaction(function () use ($actorId, $staffId, $isActive, $reason): void {
            Permission::query()
                ->where('name', 'identity.roles.assign')
                ->where('guard_name', 'web')
                ->lockForUpdate()
                ->firstOrFail();

            $actor = User::query()->lockForUpdate()->whereKey($actorId)->firstOrFail();
            $staff = User::query()->lockForUpdate()->whereKey($staffId)->firstOrFail();

            Gate::forUser($actor)->authorize(
                $isActive ? 'identity.staff.activate' : 'identity.staff.deactivate',
            );

            if (
                ! $actor->is_active
                || ! $actor->staffProfile()->exists()
                || ($actor->can('security.mfa.required') && $actor->two_factor_confirmed_at === null)
                || $actor->is($staff)
                || ! $staff->staffProfile()->exists()
            ) {
                throw new AuthorizationException('Staff account changes are not allowed for this target.');
            }

            if ($staff->is_active === $isActive) {
                return;
            }

            if (! $isActive && $this->hasRoleGrantPermission($staff) && $this->activeRoleGrantorCount() <= 1) {
                throw new AuthorizationException('The last active Super Admin cannot be disabled.');
            }

            $wasActive = $staff->is_active;
            $staff->forceFill([
                'is_active' => $isActive,
                'session_version' => $staff->session_version + 1,
            ])->save();

            $this->auditLogger->record(
                $actor,
                $isActive ? 'identity.staff.activated' : 'identity.staff.deactivated',
                $staff,
                ['is_active' => $wasActive],
                ['is_active' => $isActive],
                $reason,
            );
        });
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
