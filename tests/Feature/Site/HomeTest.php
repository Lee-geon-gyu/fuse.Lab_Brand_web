<?php

namespace Tests\Feature\Site;

use App\Enums\BoardType;
use App\Models\Board;
use App\Models\Portfolio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    private function portfolio(string $boardKey, array $attributes = []): Portfolio
    {
        $board = Board::firstOrCreate(
            ['key' => $boardKey],
            ['name' => $boardKey, 'type' => BoardType::Portfolio, 'is_system' => true, 'sort_order' => 1],
        );

        return Portfolio::create($attributes + [
            'board_id' => $board->id,
            'title' => 'TITLE-'.$boardKey,
            'slug' => 'slug-'.uniqid(),
            'is_published' => true,
        ]);
    }

    public function test_home_renders_all_sections_and_the_contact_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee("We don't stop at")
            ->assertSeeInOrder(['id="top"', 'id="slogan"', 'id="portfolio"', 'id="process"', 'id="services"', 'id="tech"', 'id="team"', 'id="why-us"', 'id="contact"'], false)
            ->assertSee(route('inquiries.store'), false)
            ->assertSee('motion/index.html?clean=1', false)
            ->assertSee('name="website"', false);
    }

    public function test_portfolio_story_shows_published_items_of_main_board_only(): void
    {
        $this->portfolio('portfolio', ['title' => 'SHOWN', 'slug' => 'shown', 'tagline' => 'Brand, run & community.']);
        $this->portfolio('portfolio', ['title' => 'HIDDEN-DRAFT', 'slug' => 'draft', 'is_published' => false]);
        $this->portfolio('portfolio-sub', ['title' => 'HIDDEN-SUB', 'slug' => 'sub']);

        $this->get('/')
            ->assertOk()
            ->assertSee('SHOWN')
            ->assertSee('Brand, run &amp; community.', false)
            ->assertDontSee('HIDDEN-DRAFT')
            ->assertDontSee('HIDDEN-SUB');
    }

    public function test_portfolio_story_orders_by_sort_order(): void
    {
        $this->portfolio('portfolio', ['title' => 'SECOND-ONE', 'slug' => 'b', 'sort_order' => 2]);
        $this->portfolio('portfolio', ['title' => 'FIRST-ONE', 'slug' => 'a', 'sort_order' => 1]);

        $this->get('/')->assertSeeInOrder(['FIRST-ONE', 'SECOND-ONE']);
    }

    public function test_portfolio_story_has_empty_state(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('곧 새로운 프로젝트가 올라옵니다.')
            ->assertDontSee('story__track', false);
    }

    public function test_home_visit_is_counted(): void
    {
        $this->get('/')->assertOk();

        $this->assertDatabaseHas('visit_stats', ['date' => now()->toDateString(), 'page_views' => 1]);
    }
}
