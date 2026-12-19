<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('Skip to main content')
            ->assertSee('href="#main-content"', false)
            ->assertSee('<main id="main-content" tabindex="-1">', false);
    }

    public function test_super_admin_must_confirm_totp_before_accessing_the_dashboard(): void
    {
        $this->seed(IdentityAccessSeeder::class);

        $user = User::factory()->unverified()->create();
        $user->staffProfile()->create();
        $user->assignRole('super-admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('security.edit'));
    }

    public function test_super_admin_with_confirmed_totp_can_access_the_dashboard_without_verified_email(): void
    {
        $this->seed(IdentityAccessSeeder::class);

        $user = User::factory()->unverified()->withTwoFactor()->create();
        $user->staffProfile()->create();
        $user->assignRole('super-admin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_super_admin_dashboard_shows_user_management_overview_and_shortcuts(): void
    {
        $this->seed(IdentityAccessSeeder::class);

        $admin = User::factory()->withTwoFactor()->create();
        $admin->staffProfile()->create();
        $admin->assignRole('super-admin');

        User::factory()->create(['name' => 'Dashboard Customer']);

        $staff = User::factory()->create(['name' => 'Dashboard Staff']);
        $staff->staffProfile()->create();

        $inactiveCustomer = User::factory()->create(['is_active' => false]);

        $response = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('User management')
            ->assertSee('Dashboard Customer')
            ->assertSee('Dashboard Staff')
            ->assertSee(route('identity.users.index'), false)
            ->assertSee(route('identity.users.create', ['type' => 'customer']), false)
            ->assertSee(route('identity.users.create', ['type' => 'staff']), false);

        $response->assertViewHas(
            'userManagement',
            fn (array $stats): bool => $stats === [
                'customers' => 2,
                'staff' => 2,
                'inactive' => 1,
            ],
        );
        $response->assertViewHas(
            'recentUsers',
            fn ($users): bool => $users->contains('id', $inactiveCustomer->id),
        );
    }

    public function test_super_admin_sees_helpful_empty_state_before_adding_other_users(): void
    {
        $this->seed(IdentityAccessSeeder::class);

        $admin = User::factory()->withTwoFactor()->create();
        $admin->staffProfile()->create();
        $admin->assignRole('super-admin');

        $response = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('User management')
            ->assertSee('No additional accounts yet.')
            ->assertSee(route('identity.users.index'), false);

        $response->assertViewHas(
            'userManagement',
            fn (array $stats): bool => $stats === [
                'customers' => 0,
                'staff' => 1,
                'inactive' => 0,
            ],
        );
        $response->assertViewHas('recentUsers', fn ($users): bool => $users->isEmpty());
    }

    public function test_staff_without_user_view_permission_does_not_see_user_management_data(): void
    {
        $this->seed(IdentityAccessSeeder::class);

        $staff = User::factory()->create();
        $staff->staffProfile()->create();
        User::factory()->create(['email' => 'private-customer@example.com']);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('User management')
            ->assertDontSee('private-customer@example.com');
    }

    public function test_migration_grants_user_management_permissions_to_existing_super_admin_role(): void
    {
        $this->seed(IdentityAccessSeeder::class);

        $role = Role::findByName('super-admin', 'web');
        $role->revokePermissionTo(
            Permission::query()
                ->whereIn('name', [
                    'identity.users.view',
                    'identity.customers.create',
                    'identity.customers.delete',
                ])
                ->where('guard_name', 'web')
                ->get(),
        );
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $migration = require base_path('database/migrations/2026_12_17_130000_grant_core_user_management_permissions.php');
        $migration->up();

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('identity.users.view'));
        $this->assertTrue($role->hasPermissionTo('identity.customers.create'));
        $this->assertTrue($role->hasPermissionTo('identity.customers.delete'));
    }
}
