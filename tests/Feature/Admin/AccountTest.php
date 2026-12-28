<?php

namespace Tests\Feature\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\AdminAccountApproved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_open_the_account_list(): void
    {
        $this->get(route('admin.accounts.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.accounts.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.accounts.index'))->assertOk();
    }

    public function test_list_shows_admins_with_status_counts_and_filter(): void
    {
        $me = User::factory()->admin()->create(['name' => '나자신', 'email' => 'me@fuselab.test']);
        User::factory()->admin()->pending()->create(['name' => '대기자', 'email' => 'waiting@fuselab.test']);
        User::factory()->create(['name' => '고객이름']);

        $this->actingAs($me)->get(route('admin.accounts.index'))
            ->assertOk()->assertSee('나자신')->assertSee('대기자')->assertDontSee('고객이름')
            ->assertViewHas('counts', fn ($counts) => $counts['pending'] === 1 && $counts['active'] === 1);

        $this->actingAs($me)->get(route('admin.accounts.index', ['status' => 'pending']))
            ->assertViewHas('accounts', fn ($accounts) => $accounts->pluck('email')->all() === ['waiting@fuselab.test']);
    }

    public function test_approving_activates_the_account_and_sends_mail(): void
    {
        Notification::fake();
        $pending = User::factory()->admin()->pending()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.accounts.approve', $pending))
            ->assertRedirect()->assertSessionHas('status');

        $this->assertSame(UserStatus::Active, $pending->fresh()->status);
        Notification::assertSentTo($pending, AdminAccountApproved::class);
    }

    public function test_suspending_blocks_further_access(): void
    {
        $target = User::factory()->admin()->create();

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.accounts.suspend', $target))->assertRedirect();
        $this->assertSame(UserStatus::Suspended, $target->fresh()->status);

        // 정지된 뒤에는 기존 세션도 관리자 화면을 쓸 수 없음
        $this->actingAs($target->fresh())->get(route('admin.dashboard'))->assertRedirect(route('admin.login'))->assertSessionHas('error');
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $me = User::factory()->admin()->create();

        $this->actingAs($me)->post(route('admin.accounts.suspend', $me))->assertRedirect()->assertSessionHas('error');

        $this->assertSame(UserStatus::Active, $me->fresh()->status);
    }

    public function test_suspended_account_can_be_restored(): void
    {
        $target = User::factory()->admin()->create(['status' => UserStatus::Suspended]);

        $this->actingAs(User::factory()->admin()->create())->post(route('admin.accounts.approve', $target));

        $this->assertSame(UserStatus::Active, $target->fresh()->status);
    }

    public function test_customer_accounts_are_not_manageable_here(): void
    {
        $customer = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.accounts.suspend', $customer))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.accounts.approve', $customer))->assertNotFound();
        $this->assertSame(UserStatus::Active, $customer->fresh()->status);
    }

    public function test_non_admins_cannot_approve(): void
    {
        $pending = User::factory()->admin()->pending()->create();

        $this->actingAs(User::factory()->create())->post(route('admin.accounts.approve', $pending))->assertRedirect(route('admin.login'));
        $this->assertSame(UserStatus::Pending, $pending->fresh()->status);
    }
}
