<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\PageSlot;
use App\Services\Pages\SlotSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSlotSyncTest extends TestCase
{
    use PageTempViews, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTempViews(['site', 'components/site']);
    }

    protected function tearDown(): void
    {
        $this->tearDownTempViews();
        parent::tearDown();
    }

    private function page(string $key, string $view = 'site.home'): Page
    {
        return Page::query()->create(['key' => $key, 'title' => $key, 'path' => '/'.$key, 'kind' => 'blade', 'view' => $view]);
    }

    public function test_sync_page_creates_updates_and_removes_slots_but_keeps_saved_values(): void
    {
        $page = $this->page('home');
        $this->writeView('site/home.blade.php', "{{ slot('home.title', 'A') }} {{ slot('home.sub', 'B', 'multiline') }} {{ slot('home.gone', 'C') }} {{ slot('home.edited', 'D') }}");
        $this->writeView('site/home/cta.blade.php', "{{ slot('home.cta', 'E') }} {{ slot('other.x', 'ignored') }}");

        $sync = app(SlotSynchronizer::class);
        $first = $sync->syncPage($page);

        $this->assertSame(5, $first['added']);
        $this->assertEqualsCanonicalizing(['home.title', 'home.sub', 'home.gone', 'home.edited', 'home.cta'], $first['keys']);
        $this->assertDatabaseMissing('page_slots', ['key' => 'other.x']);

        PageSlot::query()->where('key', 'home.edited')->update(['value' => '관리자 값']);
        PageSlot::query()->where('key', 'home.title')->update(['value' => '제목 값']);

        // 소스 변경: title 기본값·sub 유형·cta 순서가 바뀜(갱신 3), gone 삭제, edited 삭제(저장값 있음), 새 키 추가
        $this->writeView('site/home.blade.php', "{{ slot('home.title', 'A2') }} {{ slot('home.sub', 'B', 'html') }} {{ slot('home.fresh', 'F') }}");
        $this->writeView('site/home/cta.blade.php', "{{ slot('home.cta', 'E') }}");
        $second = $sync->syncPage($page);

        $this->assertSame(['added' => 1, 'updated' => 3, 'removed' => 1], array_intersect_key($second, array_flip(['added', 'updated', 'removed'])));
        $this->assertDatabaseHas('page_slots', ['key' => 'home.title', 'default_value' => 'A2', 'value' => '제목 값']);
        $this->assertDatabaseHas('page_slots', ['key' => 'home.sub', 'type' => 'html']);
        $this->assertDatabaseMissing('page_slots', ['key' => 'home.gone']);
        $this->assertDatabaseHas('page_slots', ['key' => 'home.edited', 'value' => '관리자 값']);
        $this->assertSame(['home.title', 'home.sub', 'home.fresh', 'home.cta'], $page->slots()->whereIn('key', $second['keys'])->pluck('key')->all());
    }

    public function test_sync_all_groups_slots_by_key_prefix_across_components(): void
    {
        $home = $this->page('home');
        $footer = $this->page('footer', 'components.site.footer');
        $this->writeView('site/home.blade.php', "{{ slot('home.title', 'A') }}");
        $this->writeView('components/site/footer.blade.php', "{{ slot('footer.mail', 'm') }} {{ slot('mystery.x', 'x') }}");

        $result = app(SlotSynchronizer::class)->syncAll();

        $this->assertSame(2, $result['pages']);
        $this->assertSame(['mystery'], $result['orphans']);
        $this->assertSame(['home.title'], $home->slots()->pluck('key')->all());
        $this->assertSame(['footer.mail'], $footer->slots()->pluck('key')->all());
    }

    public function test_sync_command_reports_and_rejects_unknown_page(): void
    {
        $this->page('home');
        $this->writeView('site/home.blade.php', "{{ slot('home.title', 'A') }}");

        $this->artisan('pages:sync-slots')->expectsOutputToContain('추가 1')->assertSuccessful();
        $this->artisan('pages:sync-slots', ['page' => 'home'])->expectsOutputToContain('문구 1개')->assertSuccessful();
        $this->artisan('pages:sync-slots', ['page' => 'nope'])->assertFailed();
    }

    public function test_custom_pages_are_not_scanned(): void
    {
        $page = Page::query()->create(['key' => 'about', 'title' => 'a', 'path' => '/page/about', 'kind' => 'custom']);
        $this->writeView('site/about.blade.php', "{{ slot('about.title', 'A') }}");

        $this->assertSame([], app(SlotSynchronizer::class)->syncPage($page)['keys']);
        $this->assertDatabaseCount('page_slots', 0);
    }
}
