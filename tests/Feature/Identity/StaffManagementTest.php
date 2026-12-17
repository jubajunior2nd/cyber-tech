<?php

namespace Tests\Feature\Identity;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentityAccessSeeder::class);
    }

    public function test_staff_directory_only_lists_staff_and_does_not_expose_phone_numbers(): void
    {
        $admin = $this->makeSuperAdmin();
        $staff = $this->makeStaff(['name' => 'Visible Staff']);
        $customer = User::factory()->create(['name' => 'Customer Only']);

        $this->actingAs($admin)
            ->get(route('identity.staff.index'))
            ->assertOk()
            ->assertSee('Visible Staff')
            ->assertDontSee('Customer Only')
            ->assertDontSee($staff->phone);
    }

    public function test_staff_management_requires_staff_membership_and_explicit_view_permission(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('identity.staff.index'))
            ->assertForbidden();

        $staffWithoutPermission = $this->makeStaff();

        $this->actingAs($staffWithoutPermission)
            ->get(route('identity.staff.index'))
            ->assertForbidden();
    }

    public function test_staff_details_are_not_available_for_customer_accounts(): void
    {
        $admin = $this->makeSuperAdmin();
        $customer = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('identity.staff.show', $customer))
            ->assertNotFound();
    }

    public function test_super_admin_can_update_staff_roles_with_audit_and_session_invalidation(): void
    {
        $admin = $this->makeSuperAdmin();
        $staff = $this->makeStaff();

        $this->actingAs($admin)
            ->put(route('identity.staff.roles.update', $staff), [
                'roles' => ['product-manager', 'inventory-manager'],
                'reason' => 'Approved responsibilities.',
            ])
            ->assertRedirect(route('identity.staff.show', $staff));

        $staff->refresh();
        $this->assertSame(
            ['inventory-manager', 'product-manager'],
            $staff->getRoleNames()->sort()->values()->all(),
        );
        $this->assertSame(1, $staff->session_version);

        $audit = AuditLog::query()->sole();
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertSame('identity.staff.roles_updated', $audit->action);
        $this->assertSame('Approved responsibilities.', $audit->reason);
    }

    public function test_role_update_validates_roles_and_requires_a_reason(): void
    {
        $admin = $this->makeSuperAdmin();
        $staff = $this->makeStaff();

        $this->actingAs($admin)
            ->put(route('identity.staff.roles.update', $staff), [
                'roles' => ['not-a-real-role'],
                'reason' => '',
            ])
            ->assertSessionHasErrors(['roles.0', 'reason']);

        $this->assertSame(0, $staff->fresh()->session_version);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staff_without_role_assignment_permission_cannot_change_roles(): void
    {
        $operator = $this->makeStaff();
        $operator->givePermissionTo(Permission::findByName('identity.staff.view', 'web'));
        $staff = $this->makeStaff();

        $this->actingAs($operator)
            ->put(route('identity.staff.roles.update', $staff), [
                'roles' => ['product-manager'],
                'reason' => 'Unauthorized assignment.',
            ])
            ->assertForbidden();

        $this->assertFalse($staff->fresh()->hasRole('product-manager'));
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_super_admin_can_deactivate_staff_with_reason_and_audit(): void
    {
        $admin = $this->makeSuperAdmin();
        $staff = $this->makeStaff();

        $this->actingAs($admin)
            ->patch(route('identity.staff.status.update', $staff), [
                'is_active' => '0',
                'reason' => 'Staff offboarding.',
            ])
            ->assertRedirect(route('identity.staff.show', $staff));

        $staff->refresh();
        $this->assertFalse($staff->is_active);
        $this->assertSame(1, $staff->session_version);
        $this->assertSame('identity.staff.deactivated', AuditLog::query()->sole()->action);
    }

    public function test_staff_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)
            ->patch(route('identity.staff.status.update', $admin), [
                'is_active' => '0',
                'reason' => 'Self-deactivation attempt.',
            ])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_last_active_super_admin_cannot_be_deactivated_by_another_staff_member(): void
    {
        $admin = $this->makeSuperAdmin();
        $operator = $this->makeStaff();
        $operator->givePermissionTo([
            Permission::findByName('identity.staff.view', 'web'),
            Permission::findByName('identity.staff.deactivate', 'web'),
        ]);

        $this->actingAs($operator)
            ->patch(route('identity.staff.status.update', $admin), [
                'is_active' => '0',
                'reason' => 'Attempted offboarding.',
            ])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staff_management_does_not_require_phone_verification_when_mfa_is_confirmed(): void
    {
        $admin = User::factory()->withTwoFactor()->create();
        $admin->staffProfile()->create();
        $admin->assignRole('super-admin');

        $this->actingAs($admin)
            ->get(route('identity.staff.index'))
            ->assertOk();
    }

    private function makeStaff(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->staffProfile()->create();

        return $user;
    }

    private function makeSuperAdmin(): User
    {
        $admin = User::factory()->withTwoFactor()->create();
        $admin->staffProfile()->create();
        $admin->assignRole('super-admin');

        return $admin;
    }
}
