<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    /** DB 기본값(알림 설정 등)까지 채워진 고객 */
    private function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes)->fresh();
    }

    public function test_account_page_requires_a_customer(): void
    {
        $this->get('/my/account')->assertRedirect(route('login'));
        $this->actingAs($this->customer(['name' => '김고객']))->get('/my/account')->assertOk()->assertSee('Account')->assertSee('김고객');
    }

    public function test_profile_and_notifications_are_saved(): void
    {
        $user = $this->customer(['notify_email' => true, 'notify_kakao' => false]);

        $this->actingAs($user)->put('/my/account', [
            'name' => '새 이름', 'phone' => '010-9999-8888', 'company' => 'KUMU', 'notify_kakao' => '1', 'marketing' => '1',
        ])->assertRedirect(route('customer.account.edit'));

        $user->refresh();
        $this->assertSame('새 이름', $user->name);
        $this->assertSame('010-9999-8888', $user->phone);
        $this->assertFalse($user->notify_email);
        $this->assertTrue($user->notify_kakao);
        $this->assertNotNull($user->marketing_agreed_at);
    }

    public function test_profile_requires_a_name_and_a_valid_phone(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put('/my/account', ['name' => '', 'phone' => 'abc'])->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_email_cannot_be_changed_here(): void
    {
        $user = $this->customer(['email' => 'kim@kumu.co.kr']);

        $this->actingAs($user)->put('/my/account', ['name' => '김고객', 'email' => 'hacker@evil.test']);

        $this->assertSame('kim@kumu.co.kr', $user->fresh()->email);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = $this->customer(['password' => 'Old!pass123']);

        $this->actingAs($user)->put('/my/account/password', [
            'current_password' => 'wrong', 'password' => 'Brand!new123', 'password_confirmation' => 'Brand!new123',
        ])->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('Old!pass123', $user->fresh()->password));

        $this->actingAs($user)->put('/my/account/password', [
            'current_password' => 'Old!pass123', 'password' => 'Brand!new123', 'password_confirmation' => 'Brand!new123',
        ])->assertRedirect(route('customer.account.edit'));
        $this->assertTrue(Hash::check('Brand!new123', $user->fresh()->password));
    }

    public function test_social_only_account_sets_a_password_without_the_current_one(): void
    {
        $user = $this->customer(['password' => null]);

        $this->actingAs($user)->put('/my/account/password', ['password' => 'Brand!new123', 'password_confirmation' => 'Brand!new123'])
            ->assertSessionDoesntHaveErrors();

        $this->assertTrue(Hash::check('Brand!new123', $user->fresh()->password));
    }
}
