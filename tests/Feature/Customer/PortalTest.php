<?php

namespace Tests\Feature\Customer;

use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectStep;
use App\Enums\ReviewKind;
use App\Enums\ReviewStatus;
use App\Enums\StepStatus;
use App\Models\Project;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    /** DB 기본값(알림 설정 등)까지 채워진 고객 */
    private function customer(array $attributes = []): User
    {
        return User::factory()->create($attributes)->fresh();
    }

    private function project(User $customer, array $overrides = []): Project
    {
        $project = Project::query()->create([
            'customer_id' => $customer->id,
            'title' => 'KUMU 반려견 브랜드 웹사이트',
            'current_step' => ProjectStep::Design,
            'progress' => 68,
            'status' => ProjectStatus::Active,
            'opens_on' => today()->addDays(17),
            'estimate_amount' => 12_800_000,
            ...$overrides,
        ]);

        foreach (ProjectStep::cases() as $step) {
            $project->steps()->create([
                'step_no' => $step,
                'status' => $step->value < 4 ? StepStatus::Done : ($step->value === 4 ? StepStatus::Current : StepStatus::Upcoming),
                'completed_on' => $step->value < 4 ? '2026-10-06' : null,
                'ends_on' => $step->value === 4 ? '2026-11-28' : null,
            ]);
        }

        return $project;
    }

    public function test_guests_go_to_login_and_admins_are_refused(): void
    {
        $this->get('/my')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->admin()->create())->get('/my')->assertForbidden();
    }

    public function test_customer_sees_own_project_status(): void
    {
        $customer = $this->customer(['name' => '김고객', 'phone' => '010-5678-1234']);
        $project = $this->project($customer);
        $project->updates()->create(['step_no' => ProjectStep::Design, 'title' => '시안 v1 공유']);
        $project->payments()->create(['label' => '계약금 50%', 'amount' => 6_400_000, 'status' => PaymentStatus::Paid, 'paid_on' => '2026-10-06', 'sort_order' => 1]);
        $project->payments()->create(['label' => '잔금 50%', 'amount' => 6_400_000, 'status' => PaymentStatus::Pending, 'due_note' => '오픈 후 청구', 'sort_order' => 2]);

        $this->actingAs($customer)->get('/my')->assertOk()
            ->assertSee('KUMU 반려견 브랜드 웹사이트')
            ->assertSee('68%')
            ->assertSee('STEP 04 / 07')
            ->assertSee('디자인 시안')
            ->assertSee('오픈까지 17일')
            ->assertSee('시안 v1 공유')
            ->assertSee('₩12,800,000')
            ->assertSee('계약금 50%  ₩6,400,000', false)
            ->assertSee('납부 완료 · 10.06')
            ->assertSee('오픈 후 청구')
            ->assertSee('010-****-1234');
    }

    public function test_pending_review_is_shown_with_a_link_to_the_review_screen(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $review = Review::query()->create([
            'project_id' => $project->id, 'step_no' => ProjectStep::Design, 'kind' => ReviewKind::Design,
            'title' => '디자인 시안', 'version' => 'v2', 'status' => ReviewStatus::Pending, 'due_on' => today()->addDays(2),
        ]);
        $review->pages()->create(['title' => 'Main', 'sort_order' => 1]);

        $response = $this->actingAs($customer)->get('/my')->assertOk()
            ->assertSee('시안 v2 확인 요청')
            ->assertSee('디자인 시안 v2를 확인해주세요.')
            ->assertSee('D-2')
            ->assertSee('승인하기')
            ->assertSee('확인 요청 1');

        $response->assertSee(route('customer.reviews.show', [$project, $review]), false);
    }

    public function test_customer_without_projects_sees_an_empty_state(): void
    {
        $this->actingAs($this->customer())->get('/my')->assertOk()->assertSee('아직 연결된 프로젝트가 없습니다.');
    }

    public function test_other_customers_project_is_404_and_own_can_be_selected(): void
    {
        $mine = $this->customer();
        $other = $this->customer();
        $first = $this->project($mine, ['title' => '첫 프로젝트']);
        $second = $this->project($mine, ['title' => '두 번째 프로젝트', 'status' => ProjectStatus::Paused]);
        $foreign = $this->project($other, ['title' => '남의 프로젝트']);

        $this->actingAs($mine)->get('/my?project='.$foreign->id)->assertNotFound();
        $this->actingAs($mine)->get('/my?project=999999')->assertNotFound();

        // 기본은 진행 중인 프로젝트, 번호는 01 / 02
        $this->actingAs($mine)->get('/my')->assertOk()->assertSee('첫 프로젝트')->assertSee('01 / 02')->assertDontSee('남의 프로젝트');
        $this->actingAs($mine)->get('/my?project='.$second->id)->assertOk()->assertSee('두 번째 프로젝트')->assertSee('02 / 02');
        $this->assertNotNull($first->id);
    }

    public function test_only_current_step_review_is_preferred_when_several_are_pending(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        foreach ([[ProjectStep::Design, '시안'], [ProjectStep::Launch, '최종']] as [$step, $title]) {
            Review::query()->create(['project_id' => $project->id, 'step_no' => $step, 'kind' => $step->reviewKind(), 'title' => $title, 'version' => 'v1', 'status' => ReviewStatus::Pending]);
        }

        $this->actingAs($customer)->get('/my')->assertOk()->assertSee('시안 v1 확인 요청')->assertDontSee('최종 v1 확인 요청');
    }

    public function test_timeline_links_to_reviews_and_maintenance_and_other_requests_are_listed(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer);
        $design = Review::query()->create(['project_id' => $project->id, 'step_no' => ProjectStep::Design, 'kind' => ReviewKind::Design, 'title' => '디자인 시안', 'version' => 'v2', 'status' => ReviewStatus::Pending]);
        $design->pages()->create(['title' => '메인', 'sort_order' => 0, 'content' => '']);
        $design->pages()->create(['title' => '서브 · 소개', 'sort_order' => 1, 'content' => '']);
        $doc = Review::query()->create(['project_id' => $project->id, 'step_no' => ProjectStep::Planning, 'kind' => ReviewKind::Document, 'title' => '기획서', 'version' => 'v1.2', 'status' => ReviewStatus::Pending]);

        $response = $this->actingAs($customer)->get('/my')->assertOk();

        $response->assertSee(route('customer.maintenance.index', $project), false);
        $response->assertSee(route('customer.reviews.show', [$project, $doc]), false);
        $response->assertSee('다른 확인 요청 1건');
        $response->assertSee('기획서 v1.2');
        $response->assertSee('메인 · 서브 페이지 시안이 올라왔습니다.');
        $response->assertSee(route('customer.reviews.show', [$project, $design]).'?do=approve', false);
        $response->assertSee(route('customer.reviews.show', [$project, $design]).'?do=request', false);
    }

    public function test_past_open_date_is_not_shown_as_opened_until_the_project_reaches_maintenance(): void
    {
        $customer = $this->customer();
        $project = $this->project($customer, ['opens_on' => today()->subDays(3)]);

        $this->actingAs($customer)->get('/my')->assertOk()->assertSee('오픈 일정 조율 중')->assertDontSee('오픈 완료');

        $project->update(['current_step' => ProjectStep::Maintenance]);

        $this->actingAs($customer)->get('/my')->assertOk()->assertSee('오픈 완료');
    }
}
