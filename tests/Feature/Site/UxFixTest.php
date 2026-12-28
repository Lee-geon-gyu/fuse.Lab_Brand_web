<?php

namespace Tests\Feature\Site;

use App\Enums\PortfolioCategory;
use App\Models\Board;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class UxFixTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_guard_alone_can_preview_an_unpublished_page(): void
    {
        Page::query()->create(['key' => 'about', 'title' => '소개', 'path' => '/page/about', 'kind' => 'custom', 'html' => '<b>본문</b>', 'is_published' => false]);
        // actingAs 는 기본 가드까지 바꾸므로 관리자 가드에만 로그인
        Auth::guard('admin')->login(User::factory()->admin()->create());

        $this->get('/page/about')->assertOk()->assertSee('비공개 미리보기');
    }

    public function test_header_shows_admin_menu_and_customer_menu_wins(): void
    {
        Auth::guard('admin')->login(User::factory()->admin()->create());

        $this->get('/privacy')->assertOk()
            ->assertSee('action="'.route('admin.logout').'"', false)
            ->assertDontSee('테마 전환');

        Auth::guard('web')->login(User::factory()->create());

        $this->get('/privacy')->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('action="'.route('admin.logout').'"', false);
    }

    public function test_legal_pages_show_the_signup_terms_and_footer_links_to_them(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('수집 항목: 이름, 이메일, 연락처, 회사명(선택)')
            ->assertSee('href="'.route('terms').'"', false)
            ->assertSee('href="'.route('privacy').'"', false);
        $this->get('/terms')->assertOk()->assertSee('fuse.lab 고객 포털(이하 포털)');
        $this->get('/')->assertOk()->assertSee('open-terms', false)->assertSee('수집 항목: 이름');
    }

    public function test_detail_links_back_to_the_last_list_filter_and_page(): void
    {
        $board = Board::query()->firstOrCreate(['key' => 'portfolio'], ['name' => '포트폴리오']);
        $item = Portfolio::query()->create(['board_id' => $board->id, 'slug' => 'kumu', 'title' => 'KUMU', 'is_published' => true]);
        $category = PortfolioCategory::cases()[0]->value;

        $this->get('/portfolio/'.$item->slug)->assertOk()->assertSee('href="'.route('portfolio.index').'#works"', false);

        $this->get(route('portfolio.index', ['category' => $category]))->assertOk()->assertSee('#works', false);
        $this->get(route('portfolio.index', ['category' => $category, 'page' => 2, 'partial' => 1]))->assertOk();
        $this->get('/portfolio/'.$item->slug)->assertSee('href="'.e(route('portfolio.index', ['category' => $category, 'page' => 2]).'#works').'"', false);

        $this->get(route('portfolio.index', ['category' => 'https://evil.example']))->assertOk();
        $this->get('/portfolio/'.$item->slug)->assertDontSee('evil.example', false);
    }
}
