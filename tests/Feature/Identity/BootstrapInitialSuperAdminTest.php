<?php

namespace Tests\Feature\Identity;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Identity\AssignRolesToStaff;
use App\Services\Identity\BootstrapInitialSuperAdmin;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BootstrapInitialSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentityAccessSeeder::class);
    }

    public function test_it_creates_an_audited_super_admin_account(): void
    {
        $user = app(BootstrapInitialSuperAdmin::class)->handle(
            'Initial Admin',
            'ADMIN@example.com',
            '+8801712345678',
            'a-long-enough-password',
            'a-long-enough-password',
        );

        $this->assertSame('admin@example.com', $user->email);
        $this->assertTrue($user->hasRole('super-admin'));
        $this->assertNotNull($user->staffProfile);
        $this->assertTrue(password_verify('a-long-enough-password', $user->password));

        $audit = AuditLog::query()->sole();
        $this->assertNull($audit->actor_id);
        $this->assertSame('identity.staff.initial_super_admin_bootstrapped', $audit->action);
        $this->assertSame(['roles' => ['super-admin']], $audit->after);
    }

    public function test_it_refuses_a_second_privileged_bootstrap(): void
    {
        $this->makeInitialSuperAdmin();

        try {
            $this->makeInitialSuperAdmin('second@example.com', '+8801712345679');
            $this->fail('A second privileged bootstrap should be rejected.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('bootstrap is closed', $exception->getMessage());
        }

        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_bootstrap_account_requires_mfa_before_assigning_staff_roles(): void
    {
        $superAdmin = $this->makeInitialSuperAdmin();
        $staff = User::factory()->create();
        $staff->staffProfile()->create();

        $this->expectException(AuthorizationException::class);

        app(AssignRolesToStaff::class)->handle(
            $superAdmin,
            $staff,
            ['product-manager'],
            'Attempt before MFA setup.',
        );
    }

    public function test_it_rejects_invalid_phone_numbers_without_creating_an_account(): void
    {
        try {
            $this->makeInitialSuperAdmin(phone: '01712345678');
            $this->fail('A non-E.164 phone number should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('phone', $exception->errors());
        }

        $this->assertDatabaseCount('users', 0);
    }

    private function makeInitialSuperAdmin(
        string $email = 'admin@example.com',
        string $phone = '+8801712345678',
    ): User {
        return app(BootstrapInitialSuperAdmin::class)->handle(
            'Initial Admin',
            $email,
            $phone,
            'a-long-enough-password',
            'a-long-enough-password',
        );
    }
}
