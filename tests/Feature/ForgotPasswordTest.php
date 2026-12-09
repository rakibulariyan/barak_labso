<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_links_to_forgot_password_route(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee(route('password.request'), false);
    }

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get(route('password.request'));

        $response->assertOk();
        $response->assertSee('Forgot Password');
    }

    public function test_reset_password_link_can_be_requested_and_password_reset(): void
    {
        Notification::fake();

        $user = User::create([
            'employee_id' => 'EMP-TEST-9999',
            'name' => 'Reset Test User',
            'email' => 'reset-test@baraklabso.local',
            'password' => 'old-password-123',
            'status' => 'active',
        ]);

        $response = $this->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $this->assertNotNull($token);

        $resetFormResponse = $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]));
        $resetFormResponse->assertOk();
        $resetFormResponse->assertSee('Reset Password');

        $resetResponse = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $resetResponse->assertRedirect(route('login'));
        $resetResponse->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-456', $user->password));
    }

    public function test_reset_password_fails_with_invalid_token(): void
    {
        $user = User::create([
            'employee_id' => 'EMP-TEST-9998',
            'name' => 'Invalid Token User',
            'email' => 'invalid-token@baraklabso.local',
            'password' => 'old-password-123',
            'status' => 'active',
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ]);

        $response->assertSessionHasErrors('email');
        $user->refresh();
        $this->assertTrue(Hash::check('old-password-123', $user->password));
    }
}
