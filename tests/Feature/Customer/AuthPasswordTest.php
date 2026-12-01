<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_to_customers_only_with_a_neutral_message(): void
    {
        Notification::fake();
        $customer = User::factory()->create(['email' => 'kim@kumu.co.kr']);
        $admin = User::factory()->admin()->create(['email' => 'admin@fuselab.example']);

        $this->post('/forgot-password', ['email' => 'kim@kumu.co.kr'])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => 'nobody@kumu.co.kr'])->assertSessionHas('status');
        $this->post('/forgot-password', ['email' => 'admin@fuselab.example'])->assertSessionHas('status');

        Notification::assertSentTo($customer, ResetPassword::class);
        Notification::assertNotSentTo($admin, ResetPassword::class);
    }

    public function test_reset_mail_links_to_the_reset_form_with_token_and_email(): void
    {
        $user = User::factory()->create(['email' => 'kim@kumu.co.kr']);

        $mail = (new ResetPassword('abc123'))->toMail($user);

        $this->assertSame(route('password.reset', ['token' => 'abc123', 'email' => 'kim@kumu.co.kr']), $mail->actionUrl);
    }

    public function test_password_is_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'kim@kumu.co.kr', 'password' => 'Old!pass123']);
        $token = Password::createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee('New password');

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'Brand!new123', 'password_confirmation' => 'Brand!new123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('Brand!new123', $user->fresh()->password));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'kim@kumu.co.kr', 'password' => 'Old!pass123']);

        $this->post('/reset-password', [
            'token' => 'bad', 'email' => $user->email, 'password' => 'Brand!new123', 'password_confirmation' => 'Brand!new123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Old!pass123', $user->fresh()->password));
    }
}
