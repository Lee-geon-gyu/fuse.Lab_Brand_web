<?php

namespace Tests\Feature\Admin;

use App\Enums\InquiryStatus;
use App\Enums\PostStatus;
use App\Models\Board;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\Inquiry;
use App\Models\Post;
use App\Models\User;
use App\Models\VisitStat;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function conversation(CarbonImmutable $at, bool $converted = false): ChatbotConversation
    {
        $conversation = new ChatbotConversation(['session_key' => fake()->uuid(), 'message_count' => 2, 'converted' => $converted]);
        $conversation->created_at = $at;
        $conversation->save();

        return $conversation;
    }

    private function inquiry(InquiryStatus $status = InquiryStatus::Received, ?CarbonImmutable $at = null): Inquiry
    {
        $inquiry = Inquiry::query()->create(['name' => '문의자', 'email' => 'a@b.test', 'message' => '내용', 'status' => $status]);

        if ($at) {
            $inquiry->forceFill(['created_at' => $at])->save();
        }

        return $inquiry;
    }

    public function test_dashboard_requires_an_active_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_dashboard_renders_without_any_data(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('traffic', fn ($t) => $t['visitors'] === 0 && $t['chatbotRate'] === 0.0 && $t['visitorChange'] === null && count($t['chart']) === 12);
    }

    public function test_visitor_kpis_and_chart_come_from_visit_stats(): void
    {
        $month = CarbonImmutable::now()->startOfMonth();
        VisitStat::query()->create(['date' => $month->toDateString(), 'visitors' => 300, 'page_views' => 900]);
        VisitStat::query()->create(['date' => $month->addDay()->toDateString(), 'visitors' => 200, 'page_views' => 400]);
        VisitStat::query()->create(['date' => $month->subMonth()->toDateString(), 'visitors' => 400, 'page_views' => 800]);
        VisitStat::query()->create(['date' => $month->subMonths(11)->toDateString(), 'visitors' => 50, 'page_views' => 50]);
        // 차트 범위(12개월) 밖
        VisitStat::query()->create(['date' => $month->subMonths(12)->toDateString(), 'visitors' => 999, 'page_views' => 999]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Visitors')
            ->assertViewHas('traffic', function ($t) use ($month) {
                return $t['visitors'] === 500
                    && $t['previousVisitors'] === 400
                    && $t['visitorChange'] === 25.0
                    && $t['chart'][11] === ['label' => $month->format('m'), 'visitors' => 500]
                    && $t['chart'][10]['visitors'] === 400
                    && $t['chart'][0] === ['label' => $month->subMonths(11)->format('m'), 'visitors' => 50]
                    && collect($t['chart'])->sum('visitors') === 950;
            });
    }

    public function test_chatbot_usage_and_conversion_figures(): void
    {
        $month = CarbonImmutable::now()->startOfMonth();
        VisitStat::query()->create(['date' => $month->toDateString(), 'visitors' => 200, 'page_views' => 300]);
        $now = CarbonImmutable::now();

        $first = $this->conversation($now, converted: true);
        $this->conversation($now);
        $this->conversation($now);
        $this->conversation($now->startOfMonth()->subDay());
        foreach (['ai', 'ai', 'rule'] as $source) {
            ChatbotMessage::query()->create(['chatbot_conversation_id' => $first->id, 'role' => 'assistant', 'content' => '답변', 'source' => $source]);
        }
        ChatbotMessage::query()->create(['chatbot_conversation_id' => $first->id, 'role' => 'user', 'content' => '질문']);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertViewHas('traffic', fn ($t) => $t['conversations'] === 3
                && $t['chatbotRate'] === 1.5
                && $t['aiReplies'] === 2
                && $t['converted'] === 1
                && $t['conversionRate'] === 33.3);
    }

    public function test_inquiry_and_account_figures(): void
    {
        $now = CarbonImmutable::now();
        $this->inquiry();
        $this->inquiry(InquiryStatus::Waiting);
        $this->inquiry(InquiryStatus::Waiting);
        $this->inquiry(InquiryStatus::Done, $now->startOfMonth()->subDay());

        $me = User::factory()->admin()->create(['last_login_at' => $now]);
        User::factory()->admin()->create(['last_login_at' => $now->subDays(40)]);
        User::factory()->admin()->pending()->create();
        User::factory()->create();

        $this->actingAs($me)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('inquiriesThisMonth', 3)
            ->assertViewHas('inquiriesWaiting', 2)
            ->assertViewHas('admins', ['total' => 3, 'recentLogin' => 1, 'pending' => 1])
            ->assertSee('승인 대기 1명');
    }

    public function test_recent_lists_show_latest_five_rows(): void
    {
        foreach (range(1, 6) as $i) {
            $inquiry = $this->inquiry();
            $inquiry->forceFill(['name' => "문의{$i}번"])->save();
        }
        $board = Board::query()->create(['key' => 'notice', 'name' => '공지', 'type' => 'list']);
        foreach (range(1, 6) as $i) {
            Post::query()->create(['board_id' => $board->id, 'title' => "글제목{$i}", 'status' => $i === 6 ? PostStatus::Draft : PostStatus::Published, 'views' => $i * 10]);
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('문의6번')->assertSee('문의2번')->assertDontSee('문의1번')
            ->assertSee('글제목6')->assertSee('글제목2')->assertDontSee('글제목1<')
            ->assertSee('>숨김</span>', false)->assertSee('>노출</span>', false);
    }

    public function test_month_can_be_selected_and_bad_values_fall_back_to_current_month(): void
    {
        $admin = User::factory()->admin()->create();
        $current = CarbonImmutable::now()->format('Y-m');
        $past = CarbonImmutable::now()->startOfMonth()->subMonths(3);
        VisitStat::query()->create(['date' => $past->toDateString(), 'visitors' => 77, 'page_views' => 77]);

        $this->actingAs($admin)->get(route('admin.dashboard', ['month' => $past->format('Y-m')]))
            ->assertOk()
            ->assertSee('type="month" name="month" value="'.$past->format('Y-m').'" max="'.$current.'"', false)->assertSee($past->format('Y.m'))
            ->assertViewHas('traffic', fn ($t) => $t['visitors'] === 77);

        foreach (['abc', '2999-01', '2026-13', ['x']] as $bad) {
            $this->actingAs($admin)->get(route('admin.dashboard', ['month' => $bad]))
                ->assertOk()->assertViewHas('month', fn ($month) => $month->format('Y-m') === $current);
        }
    }
}
