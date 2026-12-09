<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Part E.2/E.3: TOTP two-factor login challenge + enrollment, and the
 * password-reset broker flow.
 */
class MfaAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function enrolledUser(string $email, string $secret): User
    {
        $user = $this->user($email);
        $user->forceFill(['totp_secret' => $secret, 'mfa_enabled' => true])->save();

        return $user->fresh();
    }

    public function test_enrolled_user_is_challenged_after_password_and_correct_code_passes(): void
    {
        $google2fa = new Google2FA;
        $secret = $google2fa->generateSecretKey();
        $user = $this->enrolledUser('cashier@sarafaerp.in', $secret);

        $this->post('/login', [
            'email' => 'cashier@sarafaerp.in',
            'password' => 'password',
        ])->assertRedirect(route('login.mfa'));
        $this->assertGuest();

        $this->get(route('login.mfa'))->assertOk();

        $this->post(route('login.mfa.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        $correctCode = $google2fa->getCurrentOtp($secret);

        $this->post(route('login.mfa.verify'), ['code' => $correctCode])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_mfa_enabled_without_enrollment_is_not_challenged(): void
    {
        $admin = $this->user('admin@sarafaerp.in');
        $this->assertTrue($admin->mfa_enabled);
        $this->assertNull($admin->totp_secret);

        $this->post('/login', [
            'email' => 'admin@sarafaerp.in',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_can_enroll_via_qr_page_and_confirm_with_a_code(): void
    {
        $google2fa = new Google2FA;
        $cashier = $this->user('cashier@sarafaerp.in');

        $this->actingAs($cashier)->get(route('account.mfa'))
            ->assertOk()
            ->assertSee('<svg', false);

        $pendingSecret = session('mfa_enroll_secret');
        $this->assertNotEmpty($pendingSecret);
        $this->assertFalse($cashier->fresh()->mfa_enabled, 'enrollment must not activate before confirmation');

        $this->post(route('account.mfa.enable'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertFalse($cashier->fresh()->mfa_enabled);

        $this->post(route('account.mfa.enable'), ['code' => $google2fa->getCurrentOtp($pendingSecret)])
            ->assertRedirect();

        $fresh = $cashier->fresh();
        $this->assertTrue($fresh->mfa_enabled);
        $this->assertSame($pendingSecret, $fresh->totp_secret);
    }

    public function test_demo_login_is_not_mfa_challenged(): void
    {
        config(['app.demo_login_enabled' => true]);

        $google2fa = new Google2FA;
        $user = $this->enrolledUser('cashier@sarafaerp.in', $google2fa->generateSecretKey());

        $this->post(route('demo.login', $user))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNull(session('mfa_user_id'));
    }

    public function test_password_reset_broker_flow_end_to_end(): void
    {
        Notification::fake();

        $admin = $this->user('admin@sarafaerp.in');

        $this->post(route('password.email'), ['email' => 'admin@sarafaerp.in'])
            ->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($admin, ResetPassword::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $this->assertNotEmpty($token);

        $this->get(route('password.reset', ['token' => $token, 'email' => 'admin@sarafaerp.in']))
            ->assertOk();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'admin@sarafaerp.in',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('login'));

        $this->post('/login', ['email' => 'admin@sarafaerp.in', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'admin@sarafaerp.in', 'password' => 'NewPassword123!'])
            ->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $this->post(route('password.update'), [
            'token' => 'not-a-real-token',
            'email' => 'admin@sarafaerp.in',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $this->user('admin@sarafaerp.in')->password));
    }

    public function test_forgot_password_page_renders(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Email me a reset link');
    }
}
