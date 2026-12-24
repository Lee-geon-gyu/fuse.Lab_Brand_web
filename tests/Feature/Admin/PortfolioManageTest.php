<?php

namespace Tests\Feature\Admin;

use App\Enums\BoardType;
use App\Models\Board;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortfolioManageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Board $main;

    private Board $sub;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->main = Board::create(['key' => 'portfolio', 'name' => '포트폴리오-main', 'type' => BoardType::Portfolio, 'is_system' => true, 'sort_order' => 1]);
        $this->sub = Board::create(['key' => 'portfolio-sub', 'name' => '포트폴리오-sub', 'type' => BoardType::Portfolio, 'is_system' => true, 'sort_order' => 2]);
        $this->actingAs($this->admin);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'title' => 'KUMU Brand Site',
            'is_published' => 1,
            'board' => 'portfolio',
            'categories' => ['BRANDING'],
            'client' => 'KUMU',
            'overview' => '소개 글입니다.',
        ], $extra);
    }

    private function item(string $title, array $categories = ['MVP'], int $order = 1, ?Board $board = null): Portfolio
    {
        return Portfolio::create([
            'board_id' => ($board ?? $this->main)->id, 'title' => $title, 'slug' => str($title)->slug()->toString() ?: 'p'.$order,
            'categories' => $categories, 'is_published' => true, 'sort_order' => $order,
        ]);
    }

    public function test_requires_admin(): void
    {
        auth()->logout();
        auth('admin')->logout();
        $this->get(route('admin.portfolios.index'))->assertRedirect();

        $this->actingAs(User::factory()->create())->post(route('admin.portfolios.store'), $this->payload())->assertRedirect();
        $this->assertSame(0, Portfolio::count());
    }

    public function test_index_filters_by_board_and_category_with_counts(): void
    {
        $this->item('Alpha', ['MVP'], 1);
        $this->item('Beta', ['BRANDING', 'UI/UX'], 2);
        $this->item('Gamma', ['MVP'], 1, $this->sub);

        $this->get(route('admin.portfolios.index'))->assertOk()->assertSee('Alpha')->assertSee('Beta')->assertDontSee('Gamma')
            ->assertSee('전체 2')->assertSee('MVP 1')->assertSee('Branding 1');
        $this->get(route('admin.portfolios.index', ['category' => 'BRANDING']))->assertSee('Beta')->assertDontSee('Alpha');
        $this->get(route('admin.portfolios.index', ['board' => 'portfolio-sub']))->assertSee('Gamma')->assertDontSee('Alpha');
    }

    public function test_create_and_edit_forms_render(): void
    {
        $item = $this->item('Alpha');

        $this->get(route('admin.portfolios.create', ['board' => 'portfolio-sub']))->assertOk()->assertSee('New project');
        $this->get(route('admin.portfolios.edit', $item))->assertOk()->assertSee('Alpha')->assertSee('Edit project');
    }

    public function test_store_creates_portfolio_with_slug_and_fields(): void
    {
        $this->post(route('admin.portfolios.store'), $this->payload([
            'categories' => ['BRANDING', 'FRONT'],
            'keywords' => '브랜딩, 반응형,, 예약',
            'headline' => "첫 줄\n둘째 줄",
            'lead' => "Line one.\nLine two.",
            'site_url' => 'https://kumu.co.kr',
            'board' => 'portfolio-sub',
            'project_name' => '애견카페 쿠무 웹 브랜딩',
        ]))->assertRedirect();

        $item = Portfolio::firstOrFail();
        $this->assertSame('애견카페 쿠무 웹 브랜딩', $item->project_name);
        $this->assertSame('kumu-brand-site', $item->slug);
        $this->assertSame($this->sub->id, $item->board_id);
        $this->assertSame(['BRANDING', 'FRONT'], $item->categories);
        $this->assertSame(['브랜딩', '반응형', '예약'], $item->keywords);
        $this->assertTrue($item->is_published);
        $this->assertSame("첫 줄\n둘째 줄", $item->headline);
        $this->assertSame("Line one.\nLine two.", $item->lead);
    }

    public function test_slug_is_unique_and_falls_back_for_korean_titles(): void
    {
        $this->post(route('admin.portfolios.store'), $this->payload());
        $this->post(route('admin.portfolios.store'), $this->payload());
        $this->post(route('admin.portfolios.store'), $this->payload(['title' => '반려견 브랜드']));
        $this->post(route('admin.portfolios.store'), $this->payload(['title' => '또 다른 한글']));

        $slugs = Portfolio::orderBy('id')->pluck('slug')->all();
        $this->assertSame('kumu-brand-site', $slugs[0]);
        $this->assertSame('kumu-brand-site-2', $slugs[1]);
        $this->assertMatchesRegularExpression('/^project-\d+$/', $slugs[2]);
        $this->assertMatchesRegularExpression('/^project-\d+$/', $slugs[3]);
        $this->assertCount(4, array_unique($slugs));
    }

    public function test_slug_avoids_soft_deleted_rows_and_is_kept_on_update(): void
    {
        $this->post(route('admin.portfolios.store'), $this->payload());
        $first = Portfolio::firstOrFail();
        $first->delete();

        $this->post(route('admin.portfolios.store'), $this->payload());
        $second = Portfolio::firstOrFail();
        $this->assertSame('kumu-brand-site-2', $second->slug);

        $this->put(route('admin.portfolios.update', $second), $this->payload(['title' => '완전히 다른 제목']))->assertRedirect();
        $this->assertSame('kumu-brand-site-2', $second->fresh()->slug);
        $this->assertSame('완전히 다른 제목', $second->fresh()->title);
    }

    public function test_requires_title_category_overview_and_valid_board(): void
    {
        $this->post(route('admin.portfolios.store'), $this->payload(['title' => '']))->assertSessionHasErrors('title');
        $this->post(route('admin.portfolios.store'), $this->payload(['categories' => []]))->assertSessionHasErrors('categories');
        $this->post(route('admin.portfolios.store'), $this->payload(['categories' => ['NOPE']]))->assertSessionHasErrors('categories.0');
        $this->post(route('admin.portfolios.store'), $this->payload(['overview' => '']))->assertSessionHasErrors('overview');
        $this->post(route('admin.portfolios.store'), $this->payload(['overview' => str_repeat('가', 1001)]))->assertSessionHasErrors('overview');
        $this->post(route('admin.portfolios.store'), $this->payload(['board' => 'notice']))->assertSessionHasErrors('board');
        $this->post(route('admin.portfolios.store'), $this->payload(['site_url' => 'not a url']))->assertSessionHasErrors('site_url');
        $this->assertSame(0, Portfolio::count());
    }

    public function test_image_upload_stores_files_and_replaces_or_removes_them(): void
    {
        Storage::fake('public');

        $this->post(route('admin.portfolios.store'), $this->payload([
            'thumbnail' => UploadedFile::fake()->image('t.png', 560, 560),
            'hero' => UploadedFile::fake()->image('h.webp', 1920, 1080),
            'detail' => UploadedFile::fake()->image('d.gif', 1280, 800),
        ]))->assertSessionHasNoErrors();

        $item = Portfolio::firstOrFail();
        foreach (['thumbnail_path', 'hero_path', 'detail_path'] as $column) {
            Storage::disk('public')->assertExists($item->{$column});
        }
        $oldThumb = $item->thumbnail_path;
        $oldHero = $item->hero_path;

        $this->put(route('admin.portfolios.update', $item), $this->payload([
            'thumbnail' => UploadedFile::fake()->image('new.jpg'),
            'remove_hero' => 1,
        ]));

        $item->refresh();
        $this->assertNotSame($oldThumb, $item->thumbnail_path);
        Storage::disk('public')->assertMissing($oldThumb);
        Storage::disk('public')->assertExists($item->thumbnail_path);
        $this->assertNull($item->hero_path);
        Storage::disk('public')->assertMissing($oldHero);
        $this->assertNotNull($item->detail_path);
        $this->assertStringContainsString('/storage/portfolios/thumbnail/', $item->imageUrl('thumbnail'));
    }

    public function test_image_upload_rejects_wrong_type_and_size(): void
    {
        Storage::fake('public');

        $this->post(route('admin.portfolios.store'), $this->payload(['thumbnail' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('thumbnail');
        $this->post(route('admin.portfolios.store'), $this->payload(['hero' => UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml')]))->assertSessionHasErrors('hero');
        $this->post(route('admin.portfolios.store'), $this->payload(['detail' => UploadedFile::fake()->image('big.jpg')->size(10241)]))->assertSessionHasErrors('detail');
        $this->post(route('admin.portfolios.store'), $this->payload(['thumbnail' => UploadedFile::fake()->image('ok.jpg')->size(10240)]))->assertSessionHasNoErrors();

        $this->assertSame(1, Portfolio::count());
    }

    public function test_visibility_toggle_bulk_and_delete(): void
    {
        $a = $this->item('Alpha', order: 1);
        $b = $this->item('Beta', order: 2);
        $c = $this->item('Gamma', order: 3);

        $this->patchJson(route('admin.portfolios.visibility', $a), ['visible' => false])->assertOk()->assertJson(['visible' => false]);
        $this->assertFalse($a->fresh()->is_published);

        $this->post(route('admin.portfolios.bulk'), ['action' => 'show', 'selected' => [$a->id, $b->id]]);
        $this->assertTrue($a->fresh()->is_published);
        $this->post(route('admin.portfolios.bulk'), ['action' => 'hide', 'selected' => [$b->id]]);
        $this->assertFalse($b->fresh()->is_published);

        $this->post(route('admin.portfolios.bulk'), ['action' => 'delete', 'selected' => [$a->id, $c->id]]);
        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($c);
        $this->assertNotSoftDeleted($b);

        $this->post(route('admin.portfolios.bulk'), ['action' => 'delete', 'selected' => []])->assertSessionHasErrors('selected');

        $this->delete(route('admin.portfolios.destroy', $b))->assertRedirect(route('admin.portfolios.index', ['board' => 'portfolio']));
        $this->assertSoftDeleted($b);
    }

    public function test_reorder_saves_visible_order(): void
    {
        $a = $this->item('Alpha', order: 1);
        $b = $this->item('Beta', order: 2);
        $c = $this->item('Gamma', order: 3);

        $this->post(route('admin.portfolios.reorder'), ['order' => [$c->id, $a->id, $b->id]])->assertRedirect();

        $this->assertSame(['Gamma', 'Alpha', 'Beta'], Portfolio::ordered()->pluck('title')->all());
    }

    public function test_reorder_with_filtered_subset_keeps_hidden_items_in_place(): void
    {
        $a = $this->item('Alpha', ['MVP'], 1);
        $x = $this->item('Xray', ['FRONT'], 2);
        $b = $this->item('Beta', ['MVP'], 3);
        $other = $this->item('Other', ['MVP'], 1, $this->sub);

        // MVP 필터에서 Beta 를 Alpha 앞으로
        $this->post(route('admin.portfolios.reorder'), ['order' => [$b->id, $a->id]]);

        $this->assertSame(['Beta', 'Xray', 'Alpha'], $this->main->portfolios()->ordered()->pluck('title')->all());
        $this->assertSame(1, $other->fresh()->sort_order);
    }

    public function test_reorder_does_not_move_items_of_the_other_board(): void
    {
        $this->item('Sub1', order: 1, board: $this->sub);
        $this->item('Sub2', order: 2, board: $this->sub);
        $a = $this->item('Alpha', order: 3);
        $b = $this->item('Beta', order: 4);

        $this->post(route('admin.portfolios.reorder'), ['order' => [$b->id, $a->id]])->assertRedirect();

        $this->assertSame(['Sub1', 'Sub2', 'Beta', 'Alpha'], Portfolio::ordered()->pluck('title')->all());
    }

    public function test_new_item_goes_last(): void
    {
        $this->item('Alpha', order: 5);

        $this->post(route('admin.portfolios.store'), $this->payload(['title' => 'Fresh']));

        $this->assertSame(['Alpha', 'Fresh'], Portfolio::ordered()->pluck('title')->all());
    }
}
