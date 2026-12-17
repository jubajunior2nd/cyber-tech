<?php

namespace Tests\Feature\Identity;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Identity\AssignRolesToStaff;
use App\Services\Identity\SetStaffAccountStatus;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class IdentityAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentityAccessSeeder::class);
    }

    public function test_super_admin_can_assign_multiple_roles_with_audit_and_session_invalidation(): void
    {
        $actor = $this->makeSuperAdmin();
        $staff = $this->makeStaff();

        app(AssignRolesToStaff::class)->handle(
            $actor,
            $staff,
            ['product-manager', 'inventory-manager'],
            'Approved staff assignment.',
        );

        $this->assertSame(
            ['inventory-manager', 'product-manager'],
            $staff->fresh()->getRoleNames()->sort()->values()->all(),
        );
        $this->assertSame(1, $staff->fresh()->session_version);

        $audit = AuditLog::query()->sole();
        $this->assertSame($actor->id, $audit->actor_id);
        $this->assertSame('identity.staff.roles_updated', $audit->action);
        $this->assertSame(
            ['inventory-manager', 'product-manager'],
            $audit->after['roles'],
        );
        $this->assertSame('Approved staff assignment.', $audit->reason);
    }

    public function test_role_grants_require_permission_and_staff_mfa(): void
    {
        $actor = $this->makeStaff()->load('staffProfile');
        $actor->assignRole('super-admin');
        $staff = $this->makeStaff();

        $this->expectException(AuthorizationException::class);

        app(AssignRolesToStaff::class)->handle(
            $actor,
            $staff,
            ['product-manager'],
            'Attempt without confirmed MFA.',
        );
    }

    public function test_actor_cannot_assign_roles_to_self_or_grant_permissions_they_lack(): void
    {
        $actor = $this->makeSuperAdmin();

        try {
            app(AssignRolesToStaff::class)->handle(
                $actor,
                $actor,
                ['super-admin'],
                'Self assignment attempt.',
            );
            $this->fail('Self-assignment should be denied.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $limitedActor = $this->makeStaff()->load('staffProfile');
        $limitedActor->givePermissionTo(
            Permission::findByName('identity.roles.assign', 'web'),
        );
        $target = $this->makeStaff();

        try {
            app(AssignRolesToStaff::class)->handle(
                $limitedActor,
                $target,
                ['super-admin'],
                'Attempt to grant higher permissions.',
            );
            $this->fail('Granting permissions not held by the actor should be denied.');
        } catch (AuthorizationException) {
            $this->assertFalse($target->fresh()->hasRole('super-admin'));
        }
    }

    public function test_staff_deactivation_is_audited_and_invalidates_sessions(): void
    {
        $actor = $this->makeSuperAdmin();
        $staff = $this->makeStaff();

        app(SetStaffAccountStatus::class)->handle(
            $actor,
            $staff,
            false,
            'Staff offboarding.',
        );

        $staff->refresh();
        $this->assertFalse($staff->is_active);
        $this->assertSame(1, $staff->session_version);
        $this->assertSame('identity.staff.deactivated', AuditLog::query()->sole()->action);
    }

    public function test_session_version_change_ends_existing_authenticated_sessions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $user->increment('session_version');

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    private function makeStaff(): User
    {
        $user = User::factory()->create();
        $user->staffProfile()->create();

        return $user;
    }

    private function makeSuperAdmin(): User
    {
        $user = User::factory()->withTwoFactor()->create();
        $user->staffProfile()->create();
        $user->assignRole('super-admin');

        return $user;
    }
}
