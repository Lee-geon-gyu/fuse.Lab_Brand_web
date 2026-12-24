<?php

namespace Tests\Feature\Site;

use App\Enums\BoardType;
use App\Models\Board;
use App\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private function make(array $attributes = [], string $board = 'portfolio-sub'): Portfolio
    {
        $board = Board::firstOrCreate(
            ['key' => $board],
            ['name' => $board, 'type' => BoardType::Portfolio, 'is_system' => true],
        );
        $this->seq++;

        return Portfolio::create($attributes + [
            'board_id' => $board->id,
            'title' => '프로젝트 '.$this->seq,
            'slug' => 'project-'.$this->seq,
            'categories' => ['BRANDING'],
            'is_published' => true,
            'sort_order' => $this->seq,
        ]);
    }

    public function test_list_shows_published_items_of_both_boards_only(): void
    {
        $this->make(['title' => '서브 글'], 'portfolio-sub');
        $this->make(['title' => '메인 글'], 'portfolio');
        $this->make(['title' => '숨김 글', 'is_published' => false]);
        $this->make(['title' => '삭제 글'])->delete();

        $this->get(route('portfolio.index'))
            ->assertOk()
            ->assertSee('서브 글')
            ->assertSee('메인 글')
            ->assertDontSee('숨김 글')
            ->assertDontSee('삭제 글');
    }

    public function test_category_filter_returns_only_matching_items(): void
    {
        $this->make(['title' => '브랜딩 작업', 'categories' => ['BRANDING', 'UI/UX']]);
        $this->make(['title' => '프론트 작업', 'categories' => ['FRONT']]);

        $this->get(route('portfolio.index', ['category' => 'UI/UX']))
            ->assertOk()
            ->assertSee('브랜딩 작업')
            ->assertDontSee('프론트 작업');

        $this->get(route('portfolio.index', ['category' => 'FRONT']))
            ->assertSee('프론트 작업')
            ->assertDontSee('브랜딩 작업');
    }

    public function test_unknown_category_falls_back_to_all(): void
    {
        $this->make(['title' => '브랜딩 작업']);

        $this->get(route('portfolio.index', ['category' => 'NOPE']))
            ->assertOk()
            ->assertSee('브랜딩 작업');
    }

    public function test_partial_returns_next_page_fragment_with_has_more_header(): void
    {
        foreach (range(1, 8) as $i) {
            $this->make(['title' => sprintf('작업%02d', $i)]);
        }

        $first = $this->get(route('portfolio.index'));
        $first->assertSee('작업06')->assertDontSee('작업07');

        $partial = $this->get(route('portfolio.index', ['partial' => 1, 'page' => 2]));
        $partial->assertOk()
            ->assertSee('작업07')
            ->assertSee('작업08')
            ->assertDontSee('작업06')
            ->assertDontSee('<html', false)
            ->assertHeader('X-Has-More', '0');
        // 번호 칩은 앞 페이지에서 이어짐
        $partial->assertSee('07')->assertSee('08');

        $this->get(route('portfolio.index', ['partial' => 1, 'page' => 1]))
            ->assertHeader('X-Has-More', '1')
            ->assertSee('작업06')
            ->assertDontSee('작업07');
    }

    public function test_partial_keeps_category_filter(): void
    {
        foreach (range(1, 7) as $i) {
            $this->make(['title' => sprintf('브랜드%02d', $i), 'categories' => ['BRANDING']]);
        }
        $this->make(['title' => '프론트전용', 'categories' => ['FRONT']]);

        $this->get(route('portfolio.index', ['category' => 'BRANDING', 'partial' => 1, 'page' => 2]))
            ->assertSee('브랜드07')
            ->assertDontSee('프론트전용')
            ->assertHeader('X-Has-More', '0');
    }

    public function test_list_page_param_renders_all_pages_up_to_it(): void
    {
        foreach (range(1, 8) as $i) {
            $this->make(['title' => sprintf('작업%02d', $i)]);
        }

        $this->get(route('portfolio.index', ['page' => 2]))
            ->assertSee('작업01')
            ->assertSee('작업08');
    }

    public function test_show_renders_detail_fields_and_next_project(): void
    {
        $this->make([
            'title' => 'KUMU', 'slug' => 'kumu', 'subtitle' => 'coffee & Bakery.',
            'headline' => "사람과 반려견이\n함께 즐기는 브랜드 경험.", 'tagline' => 'Brand, web & responsive.',
            'overview' => '쿠무 소개 본문', 'keywords' => ['웹디자인', '반응형웹'], 'period' => '2025.10 — 2025.12',
            'project_name' => '애견카페 쿠무 웹 브랜딩', 'client' => 'Kumu', 'site_url' => 'https://example.com/kumu', 'screen_caption' => 'Season page, desktop.',
        ]);
        $this->make(['title' => 'NEXTONE', 'slug' => 'nextone']);

        $this->get(route('portfolio.show', 'kumu'))
            ->assertOk()
            ->assertSee('KUMU')
            ->assertSee('애견카페 쿠무 웹 브랜딩')
            ->assertSee('coffee &amp; Bakery.', false)
            ->assertSee('Brand, web &amp; responsive.', false)
            ->assertSee('# 웹디자인')
            ->assertSee('2025.10 — 2025.12')
            ->assertSee('쿠무 소개 본문')
            ->assertSee('https://example.com/kumu')
            ->assertSee('NEXT PROJECT — 02')
            ->assertSee('NEXTONE')
            ->assertSee(route('portfolio.show', 'nextone'), false);
    }

    public function test_show_falls_back_to_title_when_project_name_is_empty(): void
    {
        $this->make(['title' => 'FALLBACKTITLE', 'slug' => 'fb', 'client' => '고객사명']);

        $this->get(route('portfolio.show', 'fb'))
            ->assertOk()
            ->assertSee('<h2 class="font-sans', false)
            ->assertSeeInOrder(['<h2 class="font-sans', 'FALLBACKTITLE', '</h2>'], false);
    }

    public function test_show_wraps_next_project_to_first_and_hides_it_when_alone(): void
    {
        $this->make(['title' => 'ALPHA', 'slug' => 'alpha']);
        $last = $this->make(['title' => 'OMEGA', 'slug' => 'omega']);

        $this->get(route('portfolio.show', $last))->assertSee('NEXT PROJECT — 01');

        $last->delete();
        $this->get(route('portfolio.show', 'alpha'))->assertOk()->assertDontSee('NEXT PROJECT');
    }

    public function test_hidden_and_deleted_items_are_404(): void
    {
        $hidden = $this->make(['slug' => 'hidden', 'is_published' => false]);
        $deleted = $this->make(['slug' => 'deleted']);
        $deleted->delete();

        $this->get(route('portfolio.show', $hidden))->assertNotFound();
        $this->get('/portfolio/deleted')->assertNotFound();
        $this->get('/portfolio/missing')->assertNotFound();
    }

    public function test_detail_escapes_item_fields(): void
    {
        $this->make(['title' => '<b>XSS</b>', 'slug' => 'xss', 'overview' => '<script>alert(1)</script>']);

        $this->get(route('portfolio.show', 'xss'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_wordmark_uses_latin_slug_but_not_generated_slug(): void
    {
        $this->assertSame('KUMU', $this->make(['title' => 'KUMU', 'slug' => 'kumu'])->wordmark());
        $this->assertSame('JW PHARMA', $this->make(['title' => 'JW중외제약', 'slug' => 'jw-pharma'])->wordmark());

        $korean = $this->make(['title' => '건일제약', 'slug' => 'project-90']);
        $this->assertSame('건일제약', $korean->wordmark());
        $this->assertFalse($korean->hasLatinWordmark());
    }

    public function test_detail_hides_story_row_when_overview_is_empty(): void
    {
        $empty = $this->make(['overview' => null]);
        $filled = $this->make(['overview' => '소개 본문']);

        $this->get(route('portfolio.show', $empty))->assertOk()->assertDontSee('STORY');
        $this->get(route('portfolio.show', $filled))->assertOk()->assertSee('STORY');
    }
}
