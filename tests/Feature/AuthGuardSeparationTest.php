<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 관리자(admin 가드)·고객(web 가드) 로그인 분리: 한 브라우저(세션)에서 동시에 로그인 */
class AuthGuardSeparationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['email' => 'boss@fuselab.test']);
        $this->customer = User::factory()->create(['email' => 'kim@kumu.test']);
    }

    private function loginBoth(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        // 관리자로 로그인한 상태에서도 고객 로그인 화면이 열림
        $this->get(route('login'))->assertOk();

        $this->post(route('login'), ['email' => 'kim@kumu.test', 'password' => 'password'])
            ->assertRedirect(route('customer.home'));
    }

    public function test_admin_and_customer_can_be_logged_in_at_the_same_time(): void
    {
        $this->loginBoth();

        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->assertAuthenticatedAs($this->customer, 'web');

        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('customer.home'))->assertOk();
    }

    public function test_admin_logout_keeps_customer_logged_in(): void
    {
        $this->loginBoth();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($this->customer, 'web');
        $this->get(route('customer.home'))->assertOk();
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_customer_logout_keeps_admin_logged_in(): void
    {
        $this->loginBoth();

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest('web');
        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('customer.home'))->assertRedirect(route('login'));
    }

    public function test_admin_login_does_not_open_customer_portal(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'boss@fuselab.test', 'password' => 'password']);

        $this->assertGuest('web');
        $this->get(route('customer.home'))->assertRedirect(route('login'));
    }

    public function test_customer_login_does_not_open_admin_console(): void
    {
        $this->post(route('login'), ['email' => 'kim@kumu.test', 'password' => 'password']);

        $this->assertGuest('admin');
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }
}
