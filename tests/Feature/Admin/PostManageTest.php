<?php

namespace Tests\Feature\Admin;

use App\Enums\BoardType;
use App\Enums\PostStatus;
use App\Models\Board;
use App\Models\Portfolio;
use App\Models\Post;
use App\Models\User;
use App\Services\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostManageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Board $notice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => '관리자']);
        $this->notice = Board::create(['key' => 'notice', 'name' => '공지', 'type' => BoardType::List, 'sort_order' => 1]);
    }

    private function payload(array $extra = []): array
    {
        return array_merge(['board_id' => $this->notice->id, 'title' => '새 공지', 'body' => '<p>본문</p>', 'visible' => 1, 'intent' => 'save'], $extra);
    }

    private function makePost(string $title, PostStatus $status = PostStatus::Published, ?Board $board = null): Post
    {
        return Post::create(['board_id' => ($board ?? $this->notice)->id, 'title' => $title, 'status' => $status, 'published_at' => now(), 'user_id' => $this->admin->id]);
    }

    public function test_requires_admin(): void
    {
        $this->get(route('admin.posts.index'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.posts.create'))->assertRedirect();
    }

    public function test_index_filters_by_board_search_and_status(): void
    {
        $faq = Board::create(['key' => 'faq', 'name' => 'FAQ', 'type' => BoardType::List, 'sort_order' => 2]);
        $this->makePost('휴무 안내');
        $this->makePost('요금 문의', board: $faq);
        $this->makePost('초안 글', PostStatus::Draft);
        $this->actingAs($this->admin);

        $this->get(route('admin.posts.index'))->assertOk()->assertSee('휴무 안내')->assertSee('요금 문의')->assertSee('초안 글');
        $this->get(route('admin.posts.index', ['board' => 'faq']))->assertSee('요금 문의')->assertDontSee('휴무 안내');
        $this->get(route('admin.posts.index', ['q' => '휴무']))->assertSee('휴무 안내')->assertDontSee('요금 문의');
        $this->get(route('admin.posts.index', ['q' => '관리자', 'field' => 'author']))->assertSee('휴무 안내');
        $this->get(route('admin.posts.index', ['q' => '관리자', 'field' => 'title']))->assertDontSee('휴무 안내');
        $this->get(route('admin.posts.index', ['status' => 'draft']))->assertSee('초안 글')->assertDontSee('휴무 안내');
        $this->get(route('admin.posts.index', ['visible' => 1]))->assertDontSee('초안 글');
        $this->get(route('admin.posts.index', ['board' => 'nope']))->assertNotFound();
    }

    public function test_search_treats_wildcards_literally(): void
    {
        $this->makePost('100% 보장');
        $this->makePost('다른 글');

        $this->actingAs($this->admin)->get(route('admin.posts.index', ['q' => '%']))->assertSee('100% 보장')->assertDontSee('다른 글');
    }

    public function test_portfolio_and_table_boards_redirect_to_their_editors(): void
    {
        Board::create(['key' => 'portfolio', 'name' => '포트폴리오', 'type' => BoardType::Portfolio, 'is_system' => true, 'sort_order' => 2]);
        $table = Board::create(['key' => 'pricing', 'name' => '요금표', 'type' => BoardType::Table, 'sort_order' => 3]);
        $this->actingAs($this->admin);

        $this->get(route('admin.posts.index', ['board' => 'portfolio']))->assertRedirect(route('admin.portfolios.index', ['board' => 'portfolio']));
        $this->get(route('admin.posts.index', ['board' => 'pricing']))->assertRedirect(route('admin.boards.table.edit', $table));
    }

    public function test_table_rows_are_not_listed_as_posts(): void
    {
        $table = Board::create(['key' => 'pricing', 'name' => '요금표', 'type' => BoardType::Table, 'sort_order' => 3]);
        $this->makePost('표 한 행', board: $table);

        $this->actingAs($this->admin)->get(route('admin.posts.index'))->assertDontSee('표 한 행');
    }

    public function test_creates_published_post(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload(['is_pinned' => 1]))->assertRedirect();

        $post = Post::firstOrFail();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertTrue($post->is_pinned);
        $this->assertSame($this->admin->id, $post->user_id);
        $this->assertNotNull($post->published_at);
        $this->assertSame('<p>본문</p>', $post->body);
    }

    public function test_draft_button_and_hidden_toggle_save_as_draft(): void
    {
        $admin = $this->actingAs($this->admin);

        $admin->post(route('admin.posts.store'), $this->payload(['title' => 'A', 'intent' => 'draft']));
        $admin->post(route('admin.posts.store'), $this->payload(['title' => 'B', 'visible' => 0]));

        $this->assertSame(PostStatus::Draft, Post::where('title', 'A')->first()->status);
        $this->assertSame(PostStatus::Draft, Post::where('title', 'B')->first()->status);
        $this->assertSame(0, Post::visible()->count());
    }

    public function test_future_publish_time_schedules_and_becomes_visible_later(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload(['published_at' => now()->addDays(3)->format('Y-m-d\TH:i')]));

        $post = Post::firstOrFail();
        $this->assertSame(PostStatus::Scheduled, $post->status);
        $this->assertSame(0, Post::visible()->count());

        $this->travel(4)->days();
        $this->assertSame(1, Post::visible()->count());
    }

    public function test_past_publish_time_publishes_immediately(): void
    {
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload(['published_at' => '2026-01-02T09:00']));

        $post = Post::firstOrFail();
        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertSame('2026-01-02 09:00', $post->published_at->format('Y-m-d H:i'));
    }

    public function test_validation_failures(): void
    {
        $page = Board::create(['key' => 'pricing', 'name' => '요금', 'type' => BoardType::Table, 'sort_order' => 2]);
        $this->actingAs($this->admin);

        $this->post(route('admin.posts.store'), $this->payload(['title' => '']))->assertSessionHasErrors('title');
        $this->post(route('admin.posts.store'), $this->payload(['board_id' => $page->id]))->assertSessionHasErrors('board_id');
        $this->post(route('admin.posts.store'), $this->payload(['board_id' => 999]))->assertSessionHasErrors('board_id');
        $this->post(route('admin.posts.store'), $this->payload(['published_at' => 'abc']))->assertSessionHasErrors('published_at');
        $this->assertSame(0, Post::count());
    }

    public function test_body_is_sanitized_before_saving(): void
    {
        $dirty = '<p onclick="x()">안녕<script>alert(1)</script></p><img src="javascript:alert(1)"><img src="/storage/posts/images/a.png" onerror="x()" alt="그림">'
            .'<a href="javascript:alert(1)">나쁜</a><a href="https://example.com" target="_blank">좋은</a><iframe src="https://evil"></iframe><style>p{}</style><h2>제목</h2>';

        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload(['body' => $dirty]));

        $body = Post::firstOrFail()->body;
        $this->assertStringNotContainsString('script', $body);
        $this->assertStringNotContainsString('onclick', $body);
        $this->assertStringNotContainsString('onerror', $body);
        $this->assertStringNotContainsString('javascript:', $body);
        $this->assertStringNotContainsString('iframe', $body);
        $this->assertStringNotContainsString('<style', $body);
        $this->assertStringContainsString('<p>안녕</p>', $body);
        $this->assertStringContainsString('<img src="/storage/posts/images/a.png" alt="그림">', $body);
        $this->assertStringContainsString('href="https://example.com"', $body);
        $this->assertStringContainsString('<h2>제목</h2>', $body);
    }

    public function test_sanitizer_keeps_korean_text_and_alignment_only(): void
    {
        $sanitizer = new HtmlSanitizer;

        $this->assertSame('<p style="text-align:center">가운데 정렬</p>', $sanitizer->clean('<p style="text-align:center">가운데 정렬</p>'));
        $this->assertSame('<p>글</p>', $sanitizer->clean('<p style="position:fixed;top:0">글</p>'));
        $this->assertSame('안녕 <b>굵게</b>', $sanitizer->clean('<font color="red">안녕</font> <b>굵게</b>'));
        $this->assertSame('', $sanitizer->clean("  \n"));
        $this->assertStringNotContainsString('data:', $sanitizer->clean('<img src="data:text/html;base64,AAAA">'));
        $this->assertStringNotContainsString('href', $sanitizer->clean('<a href=" jav&#x09;ascript:alert(1)">x</a>'));
    }

    public function test_subtitle_and_linked_portfolio_are_saved_and_shown_in_form(): void
    {
        $portfolio = Portfolio::create(['board_id' => $this->notice->id, 'title' => 'KUMU 브랜드', 'slug' => 'kumu']);
        $this->actingAs($this->admin);

        $this->get(route('admin.posts.create'))->assertOk()->assertSee('상단 문구')->assertSee('연결 포트폴리오')->assertSee('KUMU 브랜드');

        $this->post(route('admin.posts.store'), $this->payload(['subtitle' => 'Brand Website · 2026', 'portfolio_id' => $portfolio->id]))->assertSessionHasNoErrors();
        $post = Post::firstOrFail();
        $this->assertSame('Brand Website · 2026', $post->subtitle);
        $this->assertSame($portfolio->id, $post->portfolio_id);

        $this->get(route('admin.posts.edit', $post))->assertSee('Brand Website · 2026');

        $this->put(route('admin.posts.update', $post), $this->payload(['subtitle' => '', 'portfolio_id' => '']))->assertSessionHasNoErrors();
        $this->assertNull($post->fresh()->portfolio_id);
        $this->post(route('admin.posts.store'), $this->payload(['portfolio_id' => 9999]))->assertSessionHasErrors('portfolio_id');
    }

    public function test_cover_and_attachments_upload(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload([
            'cover' => UploadedFile::fake()->image('cover.jpg', 600, 400),
            'attachments' => [UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf')],
        ]))->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        Storage::disk('public')->assertExists($post->cover_path);
        $attachment = $post->attachments()->firstOrFail();
        $this->assertSame('proposal.pdf', $attachment->original_name);
        Storage::disk('public')->assertExists($attachment->path);
    }

    public function test_rejects_bad_cover_and_oversized_attachment(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $this->post(route('admin.posts.store'), $this->payload(['cover' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('cover');
        $this->post(route('admin.posts.store'), $this->payload(['cover' => UploadedFile::fake()->image('big.jpg')->size(11000)]))->assertSessionHasErrors('cover');
        $this->post(route('admin.posts.store'), $this->payload(['attachments' => [UploadedFile::fake()->create('huge.zip', 21000)]]))->assertSessionHasErrors('attachments.0');
        $this->assertSame(0, Post::count());
    }

    public function test_update_replaces_cover_and_removes_attachments(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin)->post(route('admin.posts.store'), $this->payload([
            'cover' => UploadedFile::fake()->image('a.jpg'),
            'attachments' => [UploadedFile::fake()->create('a.pdf', 10), UploadedFile::fake()->create('b.pdf', 10)],
        ]));
        $post = Post::firstOrFail();
        $oldCover = $post->cover_path;
        [$first, $second] = $post->attachments()->orderBy('id')->get();

        $this->put(route('admin.posts.update', $post), $this->payload([
            'title' => '수정',
            'cover' => UploadedFile::fake()->image('b.jpg'),
            'remove_attachments' => [$first->id],
        ]))->assertRedirect();

        $post->refresh();
        $this->assertSame('수정', $post->title);
        $this->assertNotSame($oldCover, $post->cover_path);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertMissing($first->path);
        Storage::disk('public')->assertExists($second->path);
        $this->assertSame(1, $post->attachments()->count());

        $this->put(route('admin.posts.update', $post), $this->payload(['remove_cover' => 1]));
        $this->assertNull($post->fresh()->cover_path);
    }

    public function test_cannot_remove_another_posts_attachment(): void
    {
        Storage::fake('public');
        $other = $this->makePost('다른 글');
        $att = $other->attachments()->create(['disk' => 'public', 'path' => 'x.pdf', 'original_name' => 'x.pdf', 'size' => 1]);
        $mine = $this->makePost('내 글');

        $this->actingAs($this->admin)->put(route('admin.posts.update', $mine), $this->payload(['remove_attachments' => [$att->id]]));

        $this->assertDatabaseHas('attachments', ['id' => $att->id]);
    }

    public function test_edit_form_renders_and_update_can_move_board(): void
    {
        $faq = Board::create(['key' => 'faq', 'name' => 'FAQ', 'type' => BoardType::List, 'sort_order' => 2]);
        $post = $this->makePost('기존 글');
        $this->actingAs($this->admin);

        $this->get(route('admin.posts.edit', $post))->assertOk()->assertSee('기존 글')->assertSee('Edit post');
        $this->get(route('admin.posts.create', ['board' => 'faq']))->assertOk()->assertSee('New post');

        $this->put(route('admin.posts.update', $post), $this->payload(['board_id' => $faq->id, 'title' => '옮김']));
        $this->assertSame($faq->id, $post->fresh()->board_id);
    }

    public function test_destroys_post(): void
    {
        $post = $this->makePost('지울 글');

        $this->actingAs($this->admin)->delete(route('admin.posts.destroy', $post))->assertRedirect(route('admin.posts.index', ['board' => 'notice']));

        $this->assertSoftDeleted($post);
    }

    public function test_visibility_toggle_json(): void
    {
        $post = $this->makePost('토글 글');
        $this->actingAs($this->admin);

        $this->patchJson(route('admin.posts.visibility', $post), ['visible' => false])->assertOk()->assertJson(['status' => 'draft']);
        $this->assertSame(PostStatus::Draft, $post->fresh()->status);

        $this->patchJson(route('admin.posts.visibility', $post), ['visible' => true])->assertOk()->assertJson(['status' => 'published']);
        $this->assertSame(0, Post::query()->where('status', 'draft')->count());
        $this->patchJson(route('admin.posts.visibility', $post), [])->assertStatus(422);
    }

    public function test_bulk_show_hide_delete(): void
    {
        $a = $this->makePost('A');
        $b = $this->makePost('B', PostStatus::Draft);
        $c = $this->makePost('C');
        $this->actingAs($this->admin);

        $this->post(route('admin.posts.bulk'), ['action' => 'hide', 'selected' => [$a->id, $c->id]])->assertRedirect();
        $this->assertSame(3, Post::where('status', 'draft')->count());

        $this->post(route('admin.posts.bulk'), ['action' => 'show', 'selected' => [$b->id]]);
        $this->assertSame(PostStatus::Published, $b->fresh()->status);

        $this->post(route('admin.posts.bulk'), ['action' => 'delete', 'selected' => [$a->id, $b->id]]);
        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($b);
        $this->assertNotSoftDeleted($c);

        $this->post(route('admin.posts.bulk'), ['action' => 'delete', 'selected' => []])->assertSessionHasErrors('selected');
        $this->post(route('admin.posts.bulk'), ['action' => 'nuke', 'selected' => [$c->id]])->assertSessionHasErrors('action');
    }

    public function test_editor_image_upload(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $response = $this->postJson(route('admin.posts.image'), ['image' => UploadedFile::fake()->image('p.png')])->assertOk();
        $url = $response->json('url');
        $this->assertStringStartsWith('/storage/posts/images/', $url);
        Storage::disk('public')->assertExists(substr($url, strlen('/storage/')));

        $this->postJson(route('admin.posts.image'), ['image' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertStatus(422);
        $this->postJson(route('admin.posts.image'), [])->assertStatus(422);
    }
}
