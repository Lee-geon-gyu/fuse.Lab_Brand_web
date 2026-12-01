<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    private function customer(array $attributes = []): User
    {
        return User::factory()->create(['email' => 'kim@kumu.co.kr', 'password' => 'Secret!234', ...$attributes]);
    }

    public function test_login_page_always_shows_both_social_buttons(): void
    {
        config(['services.kakao.client_id' => null, 'services.google.client_id' => null]);

        $this->get('/login')->assertOk()->assertSee('Log in')->assertSee('카카오 로그인')->assertSee('Google 로그인')->assertSee('간편 로그인');
    }

    public function test_customer_logs_in_and_last_login_is_recorded(): void
    {
        $user = $this->customer();

        $this->post('/login', ['email' => 'KIM@kumu.co.kr', 'password' => 'Secret!234'])->assertRedirect(route('customer.home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_wrong_password_fails_without_signing_in(): void
    {
        $this->customer();

        $this->from('/login')->post('/login', ['email' => 'kim@kumu.co.kr', 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors(['email' => '이메일 또는 비밀번호가 올바르지 않습니다.']);
        $this->assertGuest();
    }

    public function test_admin_account_is_refused_with_admin_login_hint(): void
    {
        User::factory()->admin()->create(['email' => 'admin@fuselab.example', 'password' => 'Secret!234']);

        $this->post('/login', ['email' => 'admin@fuselab.example', 'password' => 'Secret!234'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertStringContainsString('관리자', session('errors')->first('email'));
    }

    public function test_suspended_or_pending_customers_cannot_sign_in(): void
    {
        $this->customer(['status' => 'suspended']);

        $this->post('/login', ['email' => 'kim@kumu.co.kr', 'password' => 'Secret!234'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        RateLimiter::clear('kim@kumu.co.kr|127.0.0.1');
        $this->customer();

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['email' => 'kim@kumu.co.kr', 'password' => 'wrong']);
        }

        // 올바른 비밀번호여도 제한 중에는 들어갈 수 없음
        $this->post('/login', ['email' => 'kim@kumu.co.kr', 'password' => 'Secret!234'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('너무 많습니다', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->customer())->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_signed_in_customer_is_sent_away_from_login(): void
    {
        $this->actingAs($this->customer())->get('/login')->assertRedirect(route('customer.home'));
    }
}
