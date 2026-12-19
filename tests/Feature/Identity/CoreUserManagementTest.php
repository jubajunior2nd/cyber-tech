<?php

namespace Tests\Feature\Identity;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class CoreUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentityAccessSeeder::class);
    }

    public function test_core_user_directory_lists_customers_and_staff_without_phone_numbers(): void
    {
        $admin = $this->makeSuperAdmin();
        $customer = User::factory()->create(['name' => 'Visible Customer']);
        $staff = User::factory()->create(['name' => 'Visible Staff']);
        $staff->staffProfile()->create();

        $this->actingAs($admin)
            ->get(route('identity.users.index'))
            ->assertOk()
            ->assertSee('Visible Customer')
            ->assertSee('Visible Staff')
            ->assertDontSee($customer->phone)
            ->assertDontSee($staff->phone);
    }

    public function test_core_user_management_requires_explicit_staff_permission(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('identity.users.index'))
            ->assertForbidden();

        $staffWithoutPermission = User::factory()->create();
        $staffWithoutPermission->staffProfile()->create();

        $this->actingAs($staffWithoutPermission)
            ->get(route('identity.users.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_view_staff_account_creation_form(): void
    {
        $admin = $this->makeSuperAdmin();

        $this->actingAs($admin)
            ->get(route('identity.users.create', ['type' => 'staff']))
            ->assertOk()
            ->assertSee('Add staff account')
            ->assertSee('Assign roles');
    }

    public function test_super_admin_can_create_customer_and_send_password_setup_link(): void
    {
        $admin = $this->makeSuperAdmin();
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('identity.users.store'), [
                'type' => 'customer',
                'name' => 'New Customer',
                'email' => '  CUSTOMER@EXAMPLE.COM ',
                'phone' => '01700000001',
                'reason' => 'Customer requested an account.',
            ])
            ->assertRedirect(route('identity.users.index'))
            ->assertSessionHas('status');

        $customer = User::query()->where('email', 'customer@example.com')->sole();

        $this->assertFalse($customer->staffProfile()->exists());
        $this->assertSame([], $customer->getRoleNames()->all());
        Notification::assertSentTo($customer, ResetPassword::class);

        $audit = AuditLog::query()->sole();
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertSame('identity.customer.created', $audit->action);
        $this->assertSame('Customer requested an account.', $audit->reason);
    }

    public function test_super_admin_can_create_staff_with_only_grantable_roles(): void
    {
        $admin = $this->makeSuperAdmin();
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('identity.users.store'), [
                'type' => 'staff',
                'name' => 'New Staff',
                'email' => 'new-staff@example.com',
                'phone' => '01700000002',
                'job_title' => 'Product specialist',
                'roles' => ['product-manager'],
                'reason' => 'Approved staff onboarding.',
            ])
            ->assertRedirect(route('identity.users.index'));

        $staff = User::query()->where('email', 'new-staff@example.com')->sole();

        $this->assertSame('Product specialist', $staff->staffProfile->job_title);
        $this->assertSame(['product-manager'], $staff->getRoleNames()->all());
        Notification::assertSentTo($staff, ResetPassword::class);
        $this->assertSame('identity.staff.created', AuditLog::query()->sole()->action);
    }

    public function test_account_creation_is_blocked_when_mail_transport_can_log_reset_tokens(): void
    {
        $admin = $this->makeSuperAdmin();
        config(['mail.default' => 'log']);
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('identity.users.store'), [
                'type' => 'customer',
                'name' => 'No Mail Customer',
                'email' => 'no-mail@example.com',
                'phone' => '01700000003',
                'reason' => 'Approved account.',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'no-mail@example.com']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_account_creation_rejects_failover_mailer_with_logging_fallback(): void
    {
        $admin = $this->makeSuperAdmin();
        config(['mail.default' => 'failover']);
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('identity.users.store'), [
                'type' => 'customer',
                'name' => 'Unsafe Fallback',
                'email' => 'unsafe-fallback@example.com',
                'phone' => '01700000006',
                'reason' => 'Approved account.',
            ])
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'unsafe-fallback@example.com']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_customer_creation_rejects_staff_roles_and_privileged_fields(): void
    {
        $admin = $this->makeSuperAdmin();
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $this->actingAs($admin)
            ->post(route('identity.users.store'), [
                'type' => 'customer',
                'name' => 'Role Injection',
                'email' => 'role-injection@example.com',
                'phone' => '01700000004',
                'roles' => ['super-admin'],
                'is_active' => false,
                'reason' => 'Invalid attempt.',
            ])
            ->assertSessionHasErrors(['roles', 'is_active']);

        $this->assertDatabaseMissing('users', ['email' => 'role-injection@example.com']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staff_without_role_assignment_permission_cannot_create_staff_accounts(): void
    {
        $operator = User::factory()->create();
        $operator->staffProfile()->create();
        $operator->givePermissionTo([
            Permission::findByName('identity.users.view', 'web'),
            Permission::findByName('identity.staff.create', 'web'),
        ]);
        config(['mail.default' => 'smtp']);
        Notification::fake();

        $this->actingAs($operator)
            ->post(route('identity.users.store'), [
                'type' => 'staff',
                'name' => 'Escalation Attempt',
                'email' => 'escalation@example.com',
                'phone' => '01700000005',
                'job_title' => 'Operator',
                'roles' => ['super-admin'],
                'reason' => 'Attempted role escalation.',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'escalation@example.com']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_super_admin_can_delete_customer_without_orders_with_audit(): void
    {
        $admin = $this->makeSuperAdmin();
        $customer = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('identity.users.destroy', $customer), [
                'reason' => 'Duplicate test account.',
            ])
            ->assertRedirect(route('identity.users.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
        $audit = AuditLog::query()->sole();
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertSame($customer->id, (int) $audit->subject_id);
        $this->assertSame('identity.customer.deleted', $audit->action);
        $this->assertSame('Duplicate test account.', $audit->reason);
    }

    public function test_customer_with_order_history_cannot_be_deleted(): void
    {
        $admin = $this->makeSuperAdmin();
        $customer = User::factory()->create();
        $this->createOrderFor($customer);

        $this->actingAs($admin)
            ->delete(route('identity.users.destroy', $customer), [
                'reason' => 'Attempt to erase order history.',
            ])
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $customer->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_staff_accounts_cannot_be_deleted_through_customer_deletion_route(): void
    {
        $admin = $this->makeSuperAdmin();
        $staff = User::factory()->create();
        $staff->staffProfile()->create();

        $this->actingAs($admin)
            ->delete(route('identity.users.destroy', $staff), [
                'reason' => 'Staff deletion attempt.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $staff->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function makeSuperAdmin(): User
    {
        $admin = User::factory()->withTwoFactor()->create();
        $admin->staffProfile()->create();
        $admin->assignRole('super-admin');

        return $admin;
    }

    private function createOrderFor(User $customer): Order
    {
        return Order::query()->create([
            'order_number' => 'ORD-'.str()->random(12),
            'user_id' => $customer->id,
            'status' => 'placed',
            'payment_status' => 'cod_pending',
            'fulfillment_status' => 'unassigned',
            'recipient_name' => $customer->name,
            'recipient_email' => $customer->email,
            'recipient_phone' => '01712345678',
            'recipient_email' => $customer->email,
            'division' => 'Dhaka',
            'address_line1' => '1 Example Street',
            'district' => 'Dhaka',
            'city' => 'Dhanmondi',
            'country_code' => 'BD',
            'currency' => 'BDT',
            'product_subtotal' => '100.00',
            'product_tax_total' => '0.00',
            'shipping_amount' => '0.00',
            'shipping_tax_amount' => '0.00',
            'shipping_tax_rate' => '0.00',
            'shipping_tax_inclusive' => false,
            'grand_total' => '100.00',
            'reservation_expires_at' => now()->addDay(),
        ]);
    }
}
