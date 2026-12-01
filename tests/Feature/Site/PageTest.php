<?php

namespace Tests\Feature\Site;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function custom(array $attributes = []): Page
    {
        return Page::query()->create($attributes + [
            'key' => 'about', 'title' => '회사 소개', 'path' => '/page/about', 'kind' => 'custom',
            'html' => '<section id="about-body"><b>안녕</b></section>', 'css' => '#about-body{color:red}', 'js' => 'window.aboutLoaded=1',
            'meta' => ['seo_title' => 'SEO 소개', 'seo_description' => '소개 설명'], 'is_published' => true,
        ]);
    }

    public function test_published_custom_page_renders_admin_html_css_js_and_seo(): void
    {
        $this->custom();

        $this->get('/page/about')
            ->assertOk()
            ->assertSee('<section id="about-body"><b>안녕</b></section>', false)
            ->assertSee('<style>#about-body{color:red}</style>', false)
            ->assertSee('<script>window.aboutLoaded=1</script>', false)
            ->assertSee('SEO 소개 — fuse.lab', false)
            ->assertSee('<meta name="description" content="소개 설명">', false);
    }

    public function test_title_falls_back_to_page_title(): void
    {
        $this->custom(['meta' => null]);

        $this->get('/page/about')->assertOk()->assertSee('회사 소개 — fuse.lab', false);
    }

    public function test_unpublished_page_is_404_for_visitors_and_customers_but_previewable_by_admin(): void
    {
        $this->custom(['is_published' => false]);

        $this->get('/page/about')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/page/about')->assertNotFound();
        $this->actingAs(User::factory()->admin()->pending()->create())->get('/page/about')->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())->get('/page/about')
            ->assertOk()
            ->assertSee('비공개 페이지입니다')
            ->assertSee('<b>안녕</b>', false);
    }

    public function test_unknown_slug_and_blade_page_keys_are_404(): void
    {
        Page::query()->create(['key' => 'home', 'title' => '메인', 'path' => '/', 'kind' => 'blade']);

        $this->get('/page/nothing')->assertNotFound();
        $this->get('/page/home')->assertNotFound();
        $this->get('/page/Bad_Slug')->assertNotFound();
    }

    public function test_html_block_of_blade_page_is_printed_below_content_but_custom_html_is_not_duplicated(): void
    {
        Page::query()->create([
            'key' => 'demo', 'title' => '데모', 'path' => '/demo-html', 'kind' => 'blade', 'html' => '<aside id="extra-block">추가</aside>',
        ]);
        Page::query()->create(['key' => 'empty', 'title' => '빈', 'path' => '/demo-empty', 'kind' => 'blade', 'html' => '']);
        Route::get('/demo-html', fn () => view('layouts.site'));
        Route::get('/demo-empty', fn () => view('layouts.site'));
        $this->custom();

        $this->get('/demo-html')->assertOk()->assertSeeInOrder(['</main>', '<div class="page-html-block"><aside id="extra-block">추가</aside></div>', '<footer'], false);
        $this->get('/demo-empty')->assertOk()->assertDontSee('page-html-block', false);
        $this->assertSame(1, substr_count($this->get('/page/about')->getContent(), '<b>안녕</b>'));
        $this->get('/page/about')->assertDontSee('page-html-block', false);
    }

    public function test_css_and_js_of_blade_pages_are_attached_to_the_site_layout_by_path(): void
    {
        Page::query()->create([
            'key' => 'demo', 'title' => '데모', 'path' => '/demo-pages/{item}', 'kind' => 'blade',
            'css' => '.demo{margin:0}', 'js' => 'window.demo=1',
        ]);
        Page::query()->create(['key' => 'other', 'title' => '다른', 'path' => '/other-page', 'kind' => 'blade', 'css' => '.other{x:y}']);
        Route::get('/demo-pages/{item}', fn () => view('layouts.site'));
        Route::get('/other-page', fn () => view('layouts.site'));
        Route::get('/unregistered-page', fn () => view('layouts.site'));

        $this->get('/demo-pages/42')->assertOk()->assertSee('<style>.demo{margin:0}</style>', false)->assertSee('<script>window.demo=1</script>', false)->assertDontSee('.other{x:y}', false);
        $this->get('/other-page')->assertOk()->assertSee('.other{x:y}', false)->assertDontSee('.demo{margin:0}', false);
        $this->get('/unregistered-page')->assertOk()->assertDontSee('<style>', false);
    }
}
