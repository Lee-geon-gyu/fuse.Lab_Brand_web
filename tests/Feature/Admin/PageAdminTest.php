<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\PageSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageAdminTest extends TestCase
{
    use PageTempViews, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTempViews();
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        $this->tearDownTempViews();
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create(['name' => '관리자']);
    }

    private function bladePage(): Page
    {
        $this->writeView('site/home.blade.php', <<<'BLADE'
            <h1>{{ slot('home.title', '기본 제목') }}</h1>
            <p>{{ slot('home.sub', "기본 설명\n둘째 줄", 'multiline') }}</p>
            <div>{!! slot('home.cta', '<em>문의</em>', 'html') !!}</div>
            BLADE);

        return Page::query()->create(['key' => 'home', 'title' => '메인', 'path' => '/', 'kind' => 'blade', 'view' => 'site.home']);
    }

    public function test_admin_pages_are_closed_to_guests_and_customers(): void
    {
        $this->get(route('admin.pages.index'))->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get(route('admin.pages.index'))->assertRedirect(route('admin.login'));
    }

    public function test_list_shows_both_kinds_with_counts_and_filters(): void
    {
        $this->bladePage();
        Page::query()->create(['key' => 'about', 'title' => '회사 소개', 'path' => '/page/about', 'kind' => 'custom', 'is_published' => false]);

        $this->actingAs($this->admin())->get(route('admin.pages.index'))
            ->assertOk()
            ->assertSee('총 2개')
            ->assertSee('전체 2')
            ->assertSee('기존 페이지 1')
            ->assertSee('만든 페이지 1')
            ->assertSee('/page/about')
            ->assertSee('삭제 불가');

        $this->get(route('admin.pages.index', ['kind' => 'custom']))->assertOk()->assertSee('회사 소개')->assertDontSee('삭제 불가');
    }

    public function test_create_custom_page_starts_hidden_and_validates_address(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.pages.store'), ['title' => '회사 소개', 'slug' => 'About'])
            ->assertRedirect();

        $page = Page::query()->where('key', 'about')->firstOrFail();
        $this->assertSame('/page/about', $page->path);
        $this->assertSame('custom', $page->kind);
        $this->assertFalse($page->is_published);
        $this->assertSame($admin->id, $page->updated_by);

        $this->post(route('admin.pages.store'), ['title' => '중복', 'slug' => 'about'])->assertSessionHasErrors('slug');
        $this->post(route('admin.pages.store'), ['title' => '나쁜 주소', 'slug' => 'a b/../c'])->assertSessionHasErrors('slug');
        $this->post(route('admin.pages.store'), ['title' => '', 'slug' => 'ok'])->assertSessionHasErrors('title');
        $this->assertSame(1, Page::query()->count());
    }

    public function test_edit_syncs_slots_and_saves_values_then_restores_defaults(): void
    {
        $page = $this->bladePage();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSee('문구 3')
            ->assertSee('home.title')
            ->assertSee('기본값: 기본 제목', false);

        $slots = PageSlot::query()->where('page_id', $page->id)->pluck('id', 'key');

        $this->put(route('admin.pages.update', $page), [
            'title' => '메인 페이지',
            'css' => '.a { color: red; }',
            'js' => 'console.log(1)',
            'slots' => [$slots['home.title'] => '  새 제목  ', $slots['home.sub'] => "줄1\r\n줄2", $slots['home.cta'] => '<strong>지금</strong>'],
        ])->assertRedirect();

        $page->refresh();
        $this->assertSame('메인 페이지', $page->title);
        $this->assertSame('.a { color: red; }', $page->css);
        $this->assertSame($admin->id, $page->updated_by);
        $this->assertDatabaseHas('page_slots', ['key' => 'home.title', 'value' => '새 제목']);
        $this->assertDatabaseHas('page_slots', ['key' => 'home.sub', 'value' => "줄1\n줄2"]);
        $this->assertSame('새 제목', slot_value('home.title', '기본 제목'));

        // 기본값과 같거나 비우면 value 를 지워 기본값 사용
        $this->put(route('admin.pages.update', $page), [
            'title' => '메인 페이지',
            'slots' => [$slots['home.title'] => '기본 제목', $slots['home.sub'] => ''],
        ])->assertRedirect();

        $this->assertDatabaseHas('page_slots', ['key' => 'home.title', 'value' => null]);
        $this->assertDatabaseHas('page_slots', ['key' => 'home.sub', 'value' => null]);
        $this->assertSame('기본 제목', slot_value('home.title', '기본 제목'));
    }

    public function test_edit_screen_shows_html_tab_between_slots_and_css_for_blade_pages(): void
    {
        $page = $this->bladePage();

        $this->actingAs($this->admin())->get(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertSeeInOrder(['문구 3', '>HTML<', '>CSS<', '>JS<', '>설정<'], false);
    }

    public function test_slot_value_longer_than_type_limit_is_rejected(): void
    {
        $page = $this->bladePage();
        $this->actingAs($this->admin())->get(route('admin.pages.edit', $page));
        $slot = PageSlot::query()->where('key', 'home.title')->firstOrFail();

        $this->put(route('admin.pages.update', $page), ['title' => '메인', 'slots' => [$slot->id => str_repeat('가', 501)]])
            ->assertSessionHasErrors('slots.'.$slot->id);
        $this->assertNull($slot->fresh()->value);
    }

    public function test_slots_of_other_pages_cannot_be_written_through_this_page(): void
    {
        $page = $this->bladePage();
        $other = Page::query()->create(['key' => 'portfolio', 'title' => 'p', 'path' => '/portfolio', 'kind' => 'blade']);
        $foreign = PageSlot::query()->create(['page_id' => $other->id, 'key' => 'portfolio.t', 'default_value' => 'd']);

        $this->actingAs($this->admin())->put(route('admin.pages.update', $page), ['title' => '메인', 'slots' => [$foreign->id => '침입']])->assertRedirect();

        $this->assertNull($foreign->fresh()->value);
    }

    public function test_custom_page_settings_rename_address_publish_and_seo(): void
    {
        $this->actingAs($this->admin());
        $page = Page::query()->create(['key' => 'about', 'title' => '회사 소개', 'path' => '/page/about', 'kind' => 'custom', 'is_published' => false]);
        Page::query()->create(['key' => 'taken', 'title' => 't', 'path' => '/page/taken', 'kind' => 'custom']);

        $this->put(route('admin.pages.update', $page), ['title' => 'x', 'slug' => 'taken', 'is_published' => '1'])->assertSessionHasErrors('slug');

        $this->put(route('admin.pages.update', $page), [
            'title' => '회사 소개 v2', 'slug' => 'company', 'is_published' => '1', 'html' => '<p>본문</p>',
            'seo_title' => 'SEO 제목', 'seo_description' => '설명입니다',
        ])->assertRedirect();

        $page->refresh();
        $this->assertSame(['company', '/page/company', true, '<p>본문</p>'], [$page->key, $page->path, $page->is_published, $page->html]);
        $this->assertSame(['seo_title' => 'SEO 제목', 'seo_description' => '설명입니다'], $page->meta);

        $this->put(route('admin.pages.update', $page), ['title' => 'a', 'slug' => 'company', 'is_published' => '0', 'seo_title' => '', 'seo_description' => '설명입니다'])->assertRedirect();
        $page->refresh();
        $this->assertFalse($page->is_published);
        $this->assertSame(['seo_description' => '설명입니다'], $page->meta);
    }

    public function test_blade_page_ignores_custom_only_fields_keeps_html_block_and_cannot_be_deleted(): void
    {
        $page = $this->bladePage();
        $this->actingAs($this->admin());

        $this->put(route('admin.pages.update', $page), ['title' => '메인', 'slug' => 'hacked', 'html' => '<b>x</b>', 'is_published' => '0'])->assertRedirect();

        $page->refresh();
        $this->assertSame(['home', '/', true, '<b>x</b>'], [$page->key, $page->path, $page->is_published, $page->html]);

        $this->delete(route('admin.pages.destroy', $page))->assertForbidden();
        $this->assertModelExists($page);
    }

    public function test_delete_custom_page(): void
    {
        $page = Page::query()->create(['key' => 'about', 'title' => '회사 소개', 'path' => '/page/about', 'kind' => 'custom']);

        $this->actingAs($this->admin())->delete(route('admin.pages.destroy', $page))->assertRedirect(route('admin.pages.index'));
        $this->assertModelMissing($page);
    }

    public function test_sync_button_reads_all_blade_pages(): void
    {
        $page = $this->bladePage();

        $this->actingAs($this->admin())->post(route('admin.pages.sync'))->assertRedirect(route('admin.pages.index'))->assertSessionHas('status');
        $this->assertSame(3, $page->slots()->count());
    }
}
