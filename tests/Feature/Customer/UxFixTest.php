<?php

namespace Tests\Feature\Customer;

use App\Enums\ProjectStep;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Customer\RegisterEmailCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UxFixTest extends TestCase
{
    use RefreshDatabase, ReviewFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_viewed_project_is_kept_in_subnav_review_bar_and_badge(): void
    {
        $customer = $this->customer()->fresh();
        $first = $this->project($customer);
        $second = $this->project($customer, ['title' => '둘째']);
        $review = $this->review($first);
        $home = fn ($project) => route('customer.home', ['project' => $project->id]);

        // 보는 프로젝트에는 대기 건이 없으므로 배지는 대기 건이 있는 쪽으로
        $this->actingAs($customer)->get($home($second))->assertOk()
            ->assertSee('href="'.$home($second).'#files"', false)
            ->assertSee('href="'.$home($first).'#review"', false);

        $this->get($this->url($first, 'reviews/'.$review->id))->assertOk()->assertSee('href="'.$home($first).'"', false);
        $this->get('/my/account')->assertOk()->assertSee('href="'.$home($first).'#estimate"', false);

        $this->withSession(['portal.project' => 999999])->get('/my/account')->assertOk();
    }

    public function test_customer_without_project_gets_disabled_menu_and_status_message(): void
    {
        $this->actingAs($this->customer()->fresh())->withSession(['status' => '가입이 완료되었습니다.'])->get('/my')->assertOk()
            ->assertSee('가입이 완료되었습니다.')
            ->assertSee('aria-disabled="true"', false)
            ->assertDontSee('#estimate', false);
    }

    public function test_suspended_customer_is_signed_out_with_a_notice(): void
    {
        $customer = User::factory()->create(['status' => UserStatus::Suspended]);
        Auth::guard('web')->login($customer);

        $this->get('/my')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest('web');

        Auth::guard('web')->login($customer);
        $this->getJson('/my')->assertForbidden()->assertJsonPath('message', $customer->status->label().' 상태의 계정입니다. 문의해 주세요.');
        $this->assertGuest('web');
    }

    public function test_password_errors_return_to_the_password_form(): void
    {
        $this->actingAs($this->customer()->fresh())->from('/my/account')
            ->put('/my/account/password', [])
            ->assertRedirect(route('customer.account.edit').'#password');
    }

    public function test_download_name_does_not_repeat_the_extension(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $project = $this->project($customer);
        Storage::disk('local')->put('projects/a.pdf', 'x');
        $named = $project->files()->create(['title' => 'plan.PDF', 'path' => 'projects/a.pdf']);
        $plain = $project->files()->create(['title' => 'plan', 'path' => 'projects/a.pdf']);

        $this->actingAs($customer)->get('/my/files/'.$named->id)->assertDownload('plan.PDF');
        $this->get('/my/files/'.$plain->id)->assertDownload('plan.pdf');
    }

    public function test_register_returns_to_the_intended_page(): void
    {
        Mail::fake();
        $this->mock(RegisterEmailCode::class, function ($mock) {
            $mock->shouldReceive('tooManyAttempts')->andReturn(false);
            $mock->shouldReceive('verify')->andReturn(true);
            $mock->shouldReceive('isTaken')->andReturn(false);
            $mock->shouldReceive('forget');
        });

        $this->withSession(['url.intended' => url('/my/account')])->post('/register', [
            'name' => '새고객', 'email' => 'new@kumu.co.kr', 'email_code' => '123456', 'phone' => '010-1234-5678',
            'password' => 'Passw0rd!', 'password_confirmation' => 'Passw0rd!', 'terms' => '1', 'privacy' => '1',
        ])->assertRedirect(url('/my/account'));
    }

    public function test_closed_review_hides_guidance_for_responding(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = $this->review($project, ReviewKind::Document, ['status' => ReviewStatus::Approved]);
        $this->page($review);

        $this->actingAs($customer)->get($this->url($project, 'reviews/'.$review->id))->assertOk()
            ->assertDontSee('작업이 시작됩니다')
            ->assertDontSee('서명해 주세요');

        $contract = $this->review($project, ReviewKind::Document, ['status' => ReviewStatus::ChangesRequested, 'step_no' => ProjectStep::Contract, 'title' => '계약서']);
        $this->page($contract);

        $this->get($this->url($project, 'reviews/'.$contract->id))->assertOk()
            ->assertDontSee('서명해 주세요')
            ->assertDontSee('작업이 시작됩니다');
    }
}
