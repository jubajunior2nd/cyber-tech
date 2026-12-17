<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::resetPasswords());
    }

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.request'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_link_response_does_not_disclose_whether_an_email_exists(): void
    {
        Notification::fake();

        $jsonUser = User::factory()->create();
        $knownAddressResponse = $this->postJson(route('password.request'), ['email' => $jsonUser->email]);
        $unknownAddressResponse = $this->postJson(route('password.request'), ['email' => 'unknown@example.com']);

        $knownAddressResponse->assertOk();
        $unknownAddressResponse->assertOk();
        $this->assertSame($knownAddressResponse->json('message'), $unknownAddressResponse->json('message'));
        $this->assertSame(
            'If an account exists for this email address, password reset instructions will be sent.',
            $knownAddressResponse->json('message'),
        );

        $htmlUser = User::factory()->create();
        $knownHtmlResponse = $this->from(route('password.request'))
            ->post(route('password.request'), ['email' => $htmlUser->email]);
        $unknownHtmlResponse = $this->from(route('password.request'))
            ->post(route('password.request'), ['email' => 'also-unknown@example.com']);

        $knownHtmlResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $knownAddressResponse->json('message'))
            ->assertSessionHasNoErrors();
        $unknownHtmlResponse->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $knownAddressResponse->json('message'))
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($jsonUser, ResetPassword::class);
        Notification::assertSentTo($htmlUser, ResetPassword::class);
        Notification::assertCount(2);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.request'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get(route('password.reset', $notification->token));

            $response->assertOk();

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.request'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login', absolute: false));

            return true;
        });
    }

    public function test_password_reset_invalidates_existing_sessions_and_is_audited(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertSame(1, $user->fresh()->session_version);
        $this->assertDatabaseHas('audit_logs', [
            'subject_id' => (string) $user->id,
            'subject_type' => User::class,
            'action' => 'identity.auth.password_reset',
        ]);

        $user->refresh();

        $this->actingAs($user)
            ->withSession(['auth.session_version' => 0])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
