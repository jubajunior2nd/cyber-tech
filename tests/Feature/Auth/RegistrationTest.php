<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_without_email_or_phone_verification(): void
    {
        $this->assertTrue(Features::enabled(Features::registration()));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create an account')
            ->assertDontSee('phone verification');

        $registrationResponse = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'email' => 'John.Doe@example.test',
            'phone' => '+8801712345678',
            'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->sole();

        $this->assertSame('john.doe@example.test', $user->email);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->staffProfile()->exists());
        $this->assertSame([], $user->getRoleNames()->all());
        $this->assertSame([], $user->getAllPermissions()->pluck('name')->all());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'identity.auth.login_succeeded',
            'actor_id' => $user->id,
        ]);
        $registrationResponse->assertSessionHas('auth.session_version', $user->session_version);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome, John Doe')
            ->assertSee('Manage saved addresses');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Account');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'identity.customer.registered',
            'actor_id' => $user->id,
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_registration_rejects_duplicate_email_and_phone_regardless_of_case(): void
    {
        User::factory()->create([
            'email' => 'existing@example.test',
            'phone' => '+8801712345678',
        ]);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Duplicate Customer',
                'email' => 'Existing@Example.Test',
                'phone' => '+8801712345678',
                'password' => 'StrongPassword1!',
                'password_confirmation' => 'StrongPassword1!',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'phone']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('register.store'), [])
                ->assertRedirect();
        }

        $this->post(route('register.store'), [])->assertTooManyRequests();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_client_supplied_roles_and_account_status(): void
    {
        $existingUser = User::factory()->create();

        $this->post(route('register.store'), [
            'name' => 'Attempted Admin',
            'email' => 'attempted-admin@example.test',
            'phone' => '+8801712345679',
            'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!',
            'user_id' => $existingUser->id,
            'is_active' => false,
            'role' => 'super-admin',
            'roles' => ['super-admin'],
            'permissions' => ['identity.staff.view'],
            'staff_profile' => ['job_title' => 'Administrator'],
            'email_verified_at' => now()->toISOString(),
        ])
            ->assertSessionHasErrors([
                'user_id',
                'is_active',
                'role',
                'roles',
                'permissions',
                'staff_profile',
                'email_verified_at',
            ]);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseMissing('staff_profiles', ['user_id' => $existingUser->id + 1]);
    }
}
