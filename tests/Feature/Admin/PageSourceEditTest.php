<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\PageRevision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSourceEditTest extends TestCase
{
    use PageTempViews, RefreshDatabase;

    private Page $page;

    private string $path;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpTempViews();
        $this->withoutVite();
        config(['pages.source_edit' => true, 'pages.source_edit_environments' => ['testing']]);

        $this->path = $this->writeView('site/home.blade.php', "<h1>{{ slot('home.title', '원래') }}</h1>\n");
        $this->writeView('secret.blade.php', 'SECRET');
        $this->page = Page::query()->create(['key' => 'home', 'title' => '메인', 'path' => '/', 'kind' => 'blade', 'view' => 'site.home']);
        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        $this->tearDownTempViews();
        parent::tearDown();
    }

    private function save(string $source, ?string $file = null, ?string $hash = null)
    {
        return $this->put(route('admin.pages.source.update', $this->page), array_filter([
            'file' => $file ?? 'site/home.blade.php', 'source' => $source, 'hash' => $hash,
        ]));
    }

    public function test_edit_screen_shows_source_tab_and_file_content(): void
    {
        $this->get(route('admin.pages.edit', ['page' => $this->page, 'tab' => 'source']))
            ->assertOk()
            ->assertSee('site/home.blade.php')
            ->assertSee('&lt;h1&gt;{{ slot(&#039;home.title&#039;', false);
    }

    public function test_saving_writes_file_and_creates_backup_of_previous_content(): void
    {
        $this->save("<h2>{{ slot('home.title', '새로') }}</h2>\n", hash: sha1(file_get_contents($this->path)))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame("<h2>{{ slot('home.title', '새로') }}</h2>\n", file_get_contents($this->path));
        $revision = PageRevision::query()->sole();
        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", $revision->source);
        $this->assertSame(['site/home.blade.php', $this->admin->id, $this->page->id], [$revision->file, $revision->user_id, $revision->page_id]);
    }

    public function test_unchanged_source_is_not_rewritten_or_backed_up(): void
    {
        // 브라우저·TrimStrings 가 끝 줄바꿈을 지워도 원래 파일과 같으면 변화 없음
        $this->save("<h1>{{ slot('home.title', '원래') }}</h1>")->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(0, PageRevision::query()->count());
        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
    }

    public function test_syntax_error_is_rejected_without_touching_file_or_backups(): void
    {
        $this->save("@if(true)\n<p>닫지 않음</p>\n")->assertSessionHasErrors('source');
        $this->save("<?php if ( ?>\n")->assertSessionHasErrors('source');

        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
        $this->assertSame(0, PageRevision::query()->count());
    }

    public function test_path_outside_registered_files_is_rejected(): void
    {
        foreach (['../secret.blade.php', 'secret.blade.php', 'site/../secret.blade.php', '../../../.env', '/etc/passwd', 'site/home.blade.php/../../secret.blade.php'] as $file) {
            $this->save('HACKED', $file)->assertSessionHasErrors('source');
        }

        $this->assertSame('SECRET', file_get_contents($this->viewsRoot.'/secret.blade.php'));
        $this->assertSame(0, PageRevision::query()->count());
    }

    public function test_concurrent_change_is_rejected_by_hash(): void
    {
        $stale = sha1("<h1>다른 사람이 보던 내용</h1>\n");

        $this->save('<p>덮어쓰기</p>', hash: $stale)->assertSessionHasErrors('source');
        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
    }

    public function test_restore_brings_back_backup_and_backs_up_current(): void
    {
        $this->save("<p>두번째</p>\n")->assertSessionHasNoErrors();
        $backup = PageRevision::query()->sole();

        $this->post(route('admin.pages.source.restore', [$this->page, $backup]))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
        $this->assertSame(2, PageRevision::query()->count());
        $this->assertTrue(PageRevision::query()->where('source', "<p>두번째</p>\n")->exists());
    }

    public function test_restore_of_other_pages_backup_is_404(): void
    {
        $other = Page::query()->create(['key' => 'other', 'title' => 'o', 'path' => '/o', 'kind' => 'blade', 'view' => 'site.other']);
        $foreign = PageRevision::query()->create(['page_id' => $other->id, 'file' => 'site/home.blade.php', 'source' => 'FOREIGN']);

        $this->post(route('admin.pages.source.restore', [$this->page, $foreign]))->assertNotFound();
        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
    }

    public function test_backups_are_pruned_per_file(): void
    {
        config(['pages.revision_keep' => 3]);

        foreach (range(1, 6) as $i) {
            $this->save("<p>v{$i}</p>\n")->assertSessionHasNoErrors();
        }

        $this->assertSame(3, PageRevision::query()->count());
        $this->assertSame("<p>v5</p>\n", PageRevision::query()->latest('id')->first()->source);
    }

    public function test_source_edit_is_forbidden_when_config_is_off_or_environment_not_allowed(): void
    {
        $revision = PageRevision::query()->create(['page_id' => $this->page->id, 'file' => 'site/home.blade.php', 'source' => 'OLD']);

        config(['pages.source_edit' => false]);
        $this->save('<p>x</p>')->assertForbidden();
        $this->post(route('admin.pages.source.restore', [$this->page, $revision]))->assertForbidden();
        $this->get(route('admin.pages.edit', ['page' => $this->page, 'tab' => 'source']))->assertOk()->assertDontSee('소스 저장');

        config(['pages.source_edit' => true, 'pages.source_edit_environments' => ['local']]);
        $this->save('<p>x</p>')->assertForbidden();

        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
    }

    public function test_custom_pages_have_no_source(): void
    {
        $custom = Page::query()->create(['key' => 'about', 'title' => 'a', 'path' => '/page/about', 'kind' => 'custom']);

        $this->put(route('admin.pages.source.update', $custom), ['file' => 'site/home.blade.php', 'source' => 'x'])->assertNotFound();
    }

    public function test_customers_cannot_edit_source(): void
    {
        $this->actingAs(User::factory()->create());

        $this->save('<p>x</p>')->assertRedirect(route('admin.login'));
        $this->assertSame("<h1>{{ slot('home.title', '원래') }}</h1>\n", file_get_contents($this->path));
    }
}
