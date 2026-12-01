<?php

namespace Tests\Feature\Customer;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class AuthSocialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.kakao.client_id' => 'kakao-id',
            'services.kakao.client_secret' => 'kakao-secret',
            'services.google.client_id' => null,
        ]);
    }

    private function socialReturns(string $provider, string $id, ?string $email, string $name = '카카오 고객'): void
    {
        $user = (new SocialUser)->map(['id' => $id, 'name' => $name, 'nickname' => $name, 'email' => $email]);
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andReturn($user);

        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_redirect_goes_to_the_provider_when_keys_exist(): void
    {
        $response = $this->get(route('social.redirect', 'kakao'));

        $response->assertRedirect();
        $this->assertStringContainsString('kauth.kakao.com', $response->headers->get('Location'));
    }

    public function test_redirect_without_keys_returns_to_login_with_a_notice(): void
    {
        $this->get(route('social.redirect', 'google'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_callback_is_404_without_keys_or_for_unknown_providers(): void
    {
        $this->get(route('social.callback', 'google'))->assertNotFound();
        $this->get('/auth/github/redirect')->assertNotFound();
    }

    public function test_callback_creates_a_passwordless_customer(): void
    {
        $this->socialReturns('kakao', 'k-100', 'New@Social.test');

        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('customer.home'));

        $user = User::query()->where('email', 'new@social.test')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'kakao', 'provider_user_id' => 'k-100']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_callback_links_to_an_existing_customer_with_the_same_email(): void
    {
        $existing = User::factory()->create(['email' => 'kim@kumu.co.kr', 'name' => '김고객']);
        $this->socialReturns('kakao', 'k-200', 'kim@kumu.co.kr');

        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('customer.home'));

        $this->assertSame(1, User::query()->count());
        $this->assertSame($existing->id, SocialAccount::query()->where('provider_user_id', 'k-200')->value('user_id'));
        $this->assertAuthenticatedAs($existing);
    }

    public function test_linked_social_account_signs_in_without_email_lookup(): void
    {
        $existing = User::factory()->create(['email' => 'kim@kumu.co.kr']);
        $existing->socialAccounts()->create(['provider' => 'kakao', 'provider_user_id' => 'k-300']);
        $this->socialReturns('kakao', 'k-300', null);

        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('customer.home'));

        $this->assertAuthenticatedAs($existing);
    }

    public function test_admin_email_is_refused(): void
    {
        User::factory()->admin()->create(['email' => 'admin@fuselab.example']);
        $this->socialReturns('kakao', 'k-400', 'admin@fuselab.example');

        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseMissing('social_accounts', ['provider_user_id' => 'k-400']);
    }

    public function test_missing_email_and_suspended_customers_are_refused(): void
    {
        $this->socialReturns('kakao', 'k-500', null);
        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $suspended = User::factory()->create(['email' => 'off@kumu.co.kr', 'status' => UserStatus::Suspended]);
        $this->socialReturns('kakao', 'k-501', 'off@kumu.co.kr');
        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNotNull($suspended->id);
    }

    public function test_provider_failure_returns_to_login_with_a_message(): void
    {
        $driver = Mockery::mock(Provider::class);
        $driver->shouldReceive('user')->andThrow(new \RuntimeException('denied'));
        Socialite::shouldReceive('driver')->with('kakao')->andReturn($driver);

        $this->get(route('social.callback', 'kakao'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }
}
