<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\AdminIdReminder;
use App\Notifications\AdminResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_signup_screens_render(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('Admin')->assertSee('회원가입');
        $this->get(route('admin.signup'))->assertOk()->assertSee('Join the');
        $this->get(route('admin.password.request'))->assertOk();
    }

    public function test_active_admin_logs_in_and_lands_on_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@fuselab.test']);

        $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_remember_me_sets_a_remember_cookie(): void
    {
        User::factory()->admin()->create(['email' => 'boss@fuselab.test']);

        $response = $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'password', 'remember' => '1']);

        $this->assertTrue(collect($response->headers->getCookies())->contains(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_admin_')));
    }

    public function test_customer_cannot_log_in_to_admin_console(): void
    {
        User::factory()->create(['email' => 'customer@fuselab.test']);

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => 'customer@fuselab.test', 'password' => 'password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'ID(이메일) 또는 비밀번호가 올바르지 않습니다.']);

        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->admin()->create(['email' => 'boss@fuselab.test']);

        $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pending_admin_sees_waiting_for_approval_notice(): void
    {
        User::factory()->admin()->pending()->create(['email' => 'new@fuselab.test']);

        $this->post(route('admin.login.store'), ['email' => 'new@fuselab.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => '승인 대기 중인 계정입니다. 기존 관리자가 승인하면 로그인할 수 있습니다.']);

        $this->assertGuest();
    }

    public function test_suspended_admin_cannot_log_in(): void
    {
        User::factory()->admin()->create(['email' => 'gone@fuselab.test', 'status' => UserStatus::Suspended]);

        $this->post(route('admin.login.store'), ['email' => 'gone@fuselab.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_limited_to_five_attempts_per_minute(): void
    {
        User::factory()->admin()->create(['email' => 'boss@fuselab.test']);

        foreach (range(1, 5) as $ignored) {
            $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        // 맞는 비밀번호여도 제한에 걸려 있는 동안은 거절
        $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('너무 많습니다', session('errors')->first('email'));

        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_signup_with_approval_code_creates_active_admin_who_logs_in_by_id(): void
    {
        config(['admin.signup_code' => 'open-sesame']);

        $this->post(route('admin.signup.store'), [
            'approval_code' => 'open-sesame',
            'login_id' => 'fuse_manager',
            'name' => '신규 관리자',
            'email' => 'new@fuselab.test',
            'password' => 'fuse1234',
            'password_confirmation' => 'fuse1234',
        ])->assertRedirect(route('admin.login'))->assertSessionHas('status');

        $new = User::query()->where('email', 'new@fuselab.test')->firstOrFail();
        $this->assertSame(UserRole::Admin, $new->role);
        $this->assertSame(UserStatus::Active, $new->status);
        $this->assertSame('fuse_manager', $new->login_id);

        $this->post(route('admin.login.store'), ['email' => 'fuse_manager', 'password' => 'fuse1234'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($new, 'admin');
    }

    public function test_signup_rejects_wrong_or_unconfigured_approval_code(): void
    {
        $payload = [
            'approval_code' => 'guess',
            'login_id' => 'fuse_manager',
            'name' => '신규 관리자',
            'email' => 'new@fuselab.test',
            'password' => 'fuse1234',
            'password_confirmation' => 'fuse1234',
        ];

        config(['admin.signup_code' => 'open-sesame']);
        $this->post(route('admin.signup.store'), $payload)->assertSessionHasErrors('approval_code');

        // 코드를 정하지 않았으면 빈 값으로도 가입할 수 없음
        config(['admin.signup_code' => null]);
        $this->post(route('admin.signup.store'), ['approval_code' => ''] + $payload)->assertSessionHasErrors('approval_code');
        $this->post(route('admin.signup.store'), $payload)->assertSessionHasErrors('approval_code');

        $this->assertSame(0, User::query()->count());
    }

    public function test_signup_validates_input(): void
    {
        config(['admin.signup_code' => 'open-sesame']);
        User::factory()->create(['email' => 'taken@fuselab.test', 'login_id' => 'taken_id']);

        $this->post(route('admin.signup.store'), [
            'approval_code' => 'open-sesame',
            'login_id' => 'taken_id',
            'name' => '',
            'email' => 'taken@fuselab.test',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['login_id', 'name', 'email', 'password', 'password_confirmation']);

        $this->assertSame(1, User::query()->count());
    }

    public function test_login_id_availability_check(): void
    {
        User::factory()->create(['login_id' => 'taken_id']);

        $this->getJson(route('admin.signup.id-check', ['login_id' => 'taken_id']))->assertOk()->assertJson(['available' => false]);
        $this->getJson(route('admin.signup.id-check', ['login_id' => 'free_id']))->assertOk()->assertJson(['available' => true]);
        $this->getJson(route('admin.signup.id-check', ['login_id' => 'x']))->assertOk()->assertJson(['available' => false]);
    }

    public function test_id_reminder_mail_goes_only_to_active_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create(['email' => 'boss@fuselab.test', 'login_id' => 'boss_id']);
        $customer = User::factory()->create(['email' => 'customer@fuselab.test']);
        $pending = User::factory()->admin()->pending()->create(['email' => 'new@fuselab.test']);

        $this->get(route('admin.id.request'))->assertOk();
        foreach (['boss@fuselab.test', 'customer@fuselab.test', 'new@fuselab.test', 'none@fuselab.test'] as $email) {
            $this->post(route('admin.id.email'), ['email' => $email])->assertSessionHas('status');
        }

        Notification::assertSentTo($admin, AdminIdReminder::class, fn ($n) => collect($n->toMail($admin)->introLines)->contains('ID: boss_id'));
        Notification::assertNotSentTo($customer, AdminIdReminder::class);
        Notification::assertNotSentTo($pending, AdminIdReminder::class);
    }

    public function test_password_reset_mail_goes_only_to_active_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create(['email' => 'boss@fuselab.test']);
        $customer = User::factory()->create(['email' => 'customer@fuselab.test']);
        $pending = User::factory()->admin()->pending()->create(['email' => 'new@fuselab.test']);

        foreach (['boss@fuselab.test', 'customer@fuselab.test', 'new@fuselab.test', 'none@fuselab.test'] as $email) {
            $this->post(route('admin.password.email'), ['email' => $email])->assertSessionHas('status');
        }

        Notification::assertSentTo($admin, AdminResetPassword::class, fn ($n) => str_contains($n->toMail($admin)->actionUrl, '/admin/password/reset/'.$n->token));
        Notification::assertNotSentTo($customer, AdminResetPassword::class);
        Notification::assertNotSentTo($pending, AdminResetPassword::class);
    }

    public function test_password_can_be_reset_with_mail_token(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'boss@fuselab.test']);
        $token = Password::createToken($admin);

        $this->get(route('admin.password.reset', ['token' => $token, 'email' => $admin->email]))->assertOk()->assertSee($token);

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'newpass99',
            'password_confirmation' => 'newpass99',
        ])->assertRedirect(route('admin.login'));

        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'newpass99'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_password_reset_rejects_customer_accounts_and_bad_tokens(): void
    {
        $customer = User::factory()->create(['email' => 'customer@fuselab.test']);
        $token = Password::createToken($customer);

        $this->post(route('admin.password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'newpass99',
            'password_confirmation' => 'newpass99',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(password_verify('newpass99', $customer->fresh()->password));
    }
}
