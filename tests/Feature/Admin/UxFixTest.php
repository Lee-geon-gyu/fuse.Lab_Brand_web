<?php

namespace Tests\Feature\Admin;

use App\Enums\BoardType;
use App\Enums\InquiryStatus;
use App\Enums\PostStatus;
use App\Models\Board;
use App\Models\Inquiry;
use App\Models\MaintenanceRequest;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\Review;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/** 관리자 콘솔 UX 수정의 회귀 테스트: 목록 복귀, 확인 요청 최소 내용, 오류 화면, 링크, 요청 제한 */
class UxFixTest extends ProjectTestCase
{
    private function board(string $key, BoardType $type = BoardType::List, array $attributes = []): Board
    {
        return Board::create($attributes + ['key' => $key, 'name' => $key, 'type' => $type, 'sort_order' => 1]);
    }

    private function postIn(Board $board, string $title = '글', PostStatus $status = PostStatus::Published): Post
    {
        return Post::create(['board_id' => $board->id, 'title' => $title, 'status' => $status, 'published_at' => now(), 'user_id' => $this->admin->id]);
    }

    public function test_project_screens_return_to_the_filtered_list(): void
    {
        $project = $this->makeProject();
        $list = route('admin.projects.index', ['status' => 'active', 'q' => '테스트']);
        $this->actingAs($this->admin);
        $this->get($list)->assertOk();

        $this->get(route('admin.projects.show', $project))->assertSee('href="'.e($list).'"', false);
        $this->get(route('admin.projects.create'))->assertSee('href="'.e($list).'"', false);
        $this->delete(route('admin.projects.destroy', $project))->assertRedirect($list);
    }

    public function test_deleting_a_project_removes_its_signatures(): void
    {
        Storage::fake('public');
        $project = $this->makeProject();
        $path = "signatures/{$project->id}/1.png";
        Storage::disk('public')->put($path, 'png');
        $project->reviews()->create(['step_no' => 1, 'kind' => 'document', 'title' => '기획서', 'version' => 1, 'status' => 'approved', 'signature_path' => $path]);

        $this->actingAs($this->admin)->delete(route('admin.projects.destroy', $project))->assertRedirect();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_empty_page_after_delete_goes_to_the_last_page(): void
    {
        $this->makeProject();

        $this->actingAs($this->admin)->get(route('admin.projects.index', ['page' => 3]))
            ->assertRedirect(route('admin.projects.index', ['page' => 1]));
    }

    public function test_post_screens_return_to_the_searched_list_of_the_same_board(): void
    {
        $notice = $this->board('notice');
        $faq = $this->board('faq');
        $post = $this->postIn($notice, '휴무 안내');
        $other = $this->postIn($faq, '요금');
        $this->actingAs($this->admin);

        $list = route('admin.posts.index', ['board' => 'notice', 'q' => '휴무']);
        $this->get($list)->assertOk();
        $this->get(route('admin.posts.edit', $post))->assertSee('href="'.e($list).'"', false);
        // 다른 게시판의 글은 그 게시판 목록으로
        $this->get(route('admin.posts.edit', $other))->assertSee('href="'.route('admin.posts.index', ['board' => 'faq']).'"', false);
        $this->delete(route('admin.posts.destroy', $post))->assertRedirect($list);
    }

    public function test_portfolio_screens_return_to_the_filtered_list(): void
    {
        $board = $this->board('portfolio', BoardType::Portfolio, ['is_system' => true]);
        $item = Portfolio::create(['board_id' => $board->id, 'title' => 'A', 'slug' => 'a', 'categories' => ['MVP'], 'sort_order' => 1]);
        $list = route('admin.portfolios.index', ['board' => 'portfolio', 'category' => 'MVP']);
        $this->actingAs($this->admin);
        $this->get($list)->assertOk();

        $this->get(route('admin.portfolios.edit', $item))->assertSee('href="'.e($list).'"', false);
        $this->delete(route('admin.portfolios.destroy', $item))->assertRedirect($list);
    }

    public function test_page_list_filter_is_kept_and_hidden_page_offers_preview(): void
    {
        $page = Page::query()->create(['key' => 'uxfix', 'title' => 'UX', 'path' => '/page/uxfix', 'kind' => 'custom', 'html' => '', 'css' => '', 'js' => '', 'is_published' => false]);
        $list = route('admin.pages.index', ['kind' => 'custom']);
        $this->actingAs($this->admin);
        $this->get($list)->assertOk();

        $this->get(route('admin.pages.edit', $page))->assertSee('href="'.$list.'"', false)->assertSee('미리보기 ↗')->assertDontSee('사이트에서 보기 ↗');
        $page->update(['is_published' => true]);
        $this->get(route('admin.pages.edit', $page))->assertSee('사이트에서 보기 ↗');
        $this->delete(route('admin.pages.destroy', $page))->assertRedirect($list);
    }

    public function test_table_editor_keeps_input_after_validation_failure(): void
    {
        $board = $this->board('price', BoardType::Table, ['columns' => [['key' => 'c1', 'label' => '항목']]]);
        $table = ['columns' => [['key' => 'c1', 'label' => '']], 'rows' => [['id' => null, 'cells' => ['c1' => 'UXFIX-KEEP']]]];
        $edit = route('admin.boards.table.edit', $board);

        $this->actingAs($this->admin)->from($edit)
            ->followingRedirects()
            ->put(route('admin.boards.table.update', $board), ['table' => json_encode($table)])
            ->assertSee('열 이름은 비울 수 없습니다.')
            ->assertSee('UXFIX-KEEP')
            ->assertSee('data-dirty', false);
    }

    public function test_review_needs_content_of_its_kind(): void
    {
        $project = $this->makeProject();
        $this->actingAs($this->admin);

        foreach (['document' => 'pages', 'design' => 'pages', 'final' => 'checklist'] as $kind => $field) {
            $this->post(route('admin.projects.reviews.store', $project), ['kind' => $kind, 'step_no' => 2, 'title' => '확인', 'version' => 'v1'])
                ->assertSessionHasErrors($field);
        }
        $this->assertSame(0, Review::query()->count());
    }

    public function test_review_update_cannot_remove_everything_but_accepts_already_empty_data(): void
    {
        $project = $this->makeProject();
        $data = ['step_no' => 2, 'title' => '새 제목', 'version' => 'v2'];
        $filled = $project->reviews()->create(['step_no' => 2, 'kind' => 'document', 'title' => '문서']);
        $filled->pages()->create(['title' => '1장', 'sort_order' => 0]);
        $final = $project->reviews()->create(['step_no' => 6, 'kind' => 'final', 'title' => '검수']);
        $final->checklistItems()->create(['label' => '항목', 'sort_order' => 0]);
        $empty = $project->reviews()->create(['step_no' => 2, 'kind' => 'document', 'title' => '빈 건']);
        $this->actingAs($this->admin);

        $this->put(route('admin.projects.reviews.update', [$project, $filled]), $data)->assertSessionHasErrors('pages');
        $this->put(route('admin.projects.reviews.update', [$project, $final]), $data)->assertSessionHasErrors('checklist');
        $this->assertSame(1, $filled->pages()->count());
        $this->assertSame(1, $final->checklistItems()->count());

        $this->put(route('admin.projects.reviews.update', [$project, $empty]), $data)->assertSessionHasNoErrors();
        $this->assertSame('새 제목', $empty->fresh()->title);
    }

    public function test_maintenance_page_address_links_only_web_addresses(): void
    {
        $project = $this->makeProject();
        foreach (['example.com/about', 'shop.test:8080/cart', 'javascript:alert(1)', '메인 화면'] as $url) {
            MaintenanceRequest::query()->create(['project_id' => $project->id, 'title' => '요청', 'types' => ['bug'], 'page_url' => $url, 'body' => '본문']);
        }

        $this->actingAs($this->admin)->get(route('admin.projects.show', [$project, 'tab' => 'maintenance']))
            ->assertOk()
            ->assertSee('href="https://example.com/about"', false)
            ->assertSee('href="https://shop.test:8080/cart"', false)
            ->assertDontSee('href="javascript:', false)
            ->assertDontSee('href="https://메인', false)
            ->assertSee('javascript:alert(1)')
            ->assertSee('메인 화면');
    }

    public function test_inquiry_save_keeps_the_detail_anchor(): void
    {
        $inquiry = Inquiry::query()->create(['name' => '가', 'email' => 'a@b.test', 'message' => '문의', 'privacy_agreed' => true, 'status' => InquiryStatus::Received]);

        $this->actingAs($this->admin)->patch(route('admin.inquiries.update', $inquiry), ['status' => 'done'])
            ->assertRedirect(route('admin.inquiries.show', $inquiry).'#inquiry-detail');
    }

    public function test_dashboard_post_rows_link_to_their_editor_and_show_state_text(): void
    {
        $list = $this->postIn($this->board('notice'), '숨긴 글', PostStatus::Draft);
        $table = $this->board('price', BoardType::Table, ['columns' => []]);
        $this->postIn($table, '표 행');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee('href="'.route('admin.posts.edit', $list).'"', false)
            ->assertSee('href="'.route('admin.boards.table.edit', $table).'"', false)
            ->assertSee('숨김')
            ->assertDontSee('admin-toggle', false);
    }

    public function test_error_screens_offer_the_way_back_for_each_area(): void
    {
        $this->get('/admin/nothing-here')->assertNotFound()->assertSee('대시보드로')->assertSee('이전 화면으로');
        $this->get('/my/nothing-here')->assertNotFound()->assertSee('마이페이지로');
        $this->get('/nothing-here')->assertNotFound()->assertSee('fuse.lab 홈으로')->assertSee('이전 화면으로');
        $this->delete('/admin/login')->assertStatus(405)->assertSee('405')->assertSee('대시보드로');

        Route::get('/admin/uxfix-502', fn () => abort(502));
        $this->get('/admin/uxfix-502')->assertStatus(502)->assertSee('502')->assertSee('대시보드로');
    }

    public function test_reset_password_screen_links_back(): void
    {
        $this->get(route('admin.password.reset', 'expired'))
            ->assertSee(route('admin.password.request'), false)
            ->assertSee(route('admin.login'), false);
    }

    public function test_throttle_counts_each_auth_route_separately(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.id.email'), []);
        }
        $this->post(route('admin.id.email'), [])->assertStatus(429);
        $this->post(route('admin.password.email'), [])->assertStatus(302);
        $this->post(route('admin.signup.store'), [])->assertStatus(302);
        $this->get(route('admin.signup.id-check', ['login_id' => 'uxfix']))->assertOk();
    }
}
