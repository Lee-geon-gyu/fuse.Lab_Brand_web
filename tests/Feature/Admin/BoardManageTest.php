<?php

namespace Tests\Feature\Admin;

use App\Enums\BoardType;
use App\Enums\PostStatus;
use App\Models\Attachment;
use App\Models\Board;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BoardManageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function board(string $key, BoardType $type = BoardType::List, bool $system = false, int $order = 1): Board
    {
        return Board::create(['key' => $key, 'name' => $key.' 게시판', 'type' => $type, 'is_system' => $system, 'sort_order' => $order]);
    }

    public function test_guests_and_customers_cannot_open_board_management(): void
    {
        $this->get(route('admin.boards.index'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('admin.boards.index'))->assertRedirect();
    }

    public function test_lists_boards_with_counts(): void
    {
        $board = $this->board('notice');
        Post::create(['board_id' => $board->id, 'title' => '안내', 'status' => PostStatus::Published]);

        $this->actingAs($this->admin())->get(route('admin.boards.index'))
            ->assertOk()->assertSee('notice')->assertSee('1건')->assertSee('게시판 추가');
    }

    public function test_adds_board_with_valid_key(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.boards.store'), ['key' => 'recruit-2', 'name' => '채용', 'type' => 'list'])
            ->assertRedirect(route('admin.boards.index'));

        $this->assertDatabaseHas('boards', ['key' => 'recruit-2', 'type' => 'list', 'is_system' => false]);
    }

    public function test_table_board_starts_with_columns(): void
    {
        $this->actingAs($this->admin())->post(route('admin.boards.store'), ['key' => 'price', 'name' => '요금', 'type' => 'table']);

        $this->assertCount(2, Board::where('key', 'price')->firstOrFail()->columns);
    }

    public function test_rejects_invalid_duplicate_or_portfolio_keys(): void
    {
        $this->board('notice');
        $admin = $this->admin();

        foreach (['Notice', 'ab cd', '공지', 'a_b', 'notice'] as $key) {
            $this->actingAs($admin)->post(route('admin.boards.store'), ['key' => $key, 'name' => '이름', 'type' => 'list'])
                ->assertSessionHasErrors('key');
        }
        $this->actingAs($admin)->post(route('admin.boards.store'), ['key' => 'x', 'name' => '이름', 'type' => 'portfolio'])
            ->assertSessionHasErrors('type');
        $this->assertSame(1, Board::count());
    }

    public function test_renames_board(): void
    {
        $board = $this->board('notice');

        $this->actingAs($this->admin())->put(route('admin.boards.update', $board), ['name' => '새 이름'])->assertRedirect();

        $this->assertSame('새 이름', $board->fresh()->name);
        $this->actingAs($this->admin())->put(route('admin.boards.update', $board), ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_system_board_cannot_be_deleted(): void
    {
        $board = $this->board('portfolio', BoardType::Portfolio, true);

        $this->actingAs($this->admin())->delete(route('admin.boards.destroy', $board))->assertSessionHasErrors('board');

        $this->assertDatabaseHas('boards', ['key' => 'portfolio']);
    }

    public function test_deleting_board_removes_posts_and_attachment_files(): void
    {
        Storage::fake('public');
        $board = $this->board('notice');
        $post = Post::create(['board_id' => $board->id, 'title' => '글', 'status' => PostStatus::Published, 'cover_path' => 'posts/covers/a.jpg']);
        Storage::disk('public')->put('posts/covers/a.jpg', 'x');
        Storage::disk('public')->put('posts/attachments/b.pdf', 'x');
        $post->attachments()->create(['disk' => 'public', 'path' => 'posts/attachments/b.pdf', 'original_name' => 'b.pdf', 'size' => 1]);
        $trashed = Post::create(['board_id' => $board->id, 'title' => '지운 글', 'status' => PostStatus::Draft]);
        $trashed->delete();

        $this->actingAs($this->admin())->delete(route('admin.boards.destroy', $board))->assertRedirect(route('admin.boards.index'));

        $this->assertDatabaseMissing('boards', ['key' => 'notice']);
        $this->assertSame(0, Post::withTrashed()->count());
        $this->assertSame(0, Attachment::count());
        Storage::disk('public')->assertMissing('posts/covers/a.jpg');
        Storage::disk('public')->assertMissing('posts/attachments/b.pdf');
    }

    public function test_moves_boards_up_and_down(): void
    {
        $a = $this->board('a', order: 1);
        $b = $this->board('b', order: 2);
        $c = $this->board('c', order: 3);
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.boards.move', $c), ['direction' => 'up'])->assertRedirect();
        $this->assertSame(['a', 'c', 'b'], Board::orderBy('sort_order')->pluck('key')->all());

        $this->actingAs($admin)->post(route('admin.boards.move', $a), ['direction' => 'down']);
        $this->assertSame(['c', 'a', 'b'], Board::orderBy('sort_order')->pluck('key')->all());

        // 맨 위에서 위로 → 그대로
        $this->actingAs($admin)->post(route('admin.boards.move', $c), ['direction' => 'up']);
        $this->assertSame(['c', 'a', 'b'], Board::orderBy('sort_order')->pluck('key')->all());
    }

    public function test_move_works_even_when_sort_orders_collide(): void
    {
        $a = $this->board('a', order: 0);
        $b = $this->board('b', order: 0);

        $this->actingAs($this->admin())->post(route('admin.boards.move', $b), ['direction' => 'up']);

        $this->assertSame(['b', 'a'], Board::orderBy('sort_order')->pluck('key')->all());
    }

    public function test_table_editor_saves_columns_and_rows(): void
    {
        $board = $this->board('pricing', BoardType::Table);
        $admin = $this->admin();
        $payload = fn (array $table) => ['table' => json_encode($table)];

        $this->actingAs($admin)->put(route('admin.boards.table.update', $board), $payload([
            'columns' => [['key' => 'c1', 'label' => '플랜'], ['key' => 'c2', 'label' => '가격']],
            'rows' => [
                ['id' => null, 'cells' => ['c1' => 'Basic', 'c2' => '10']],
                ['id' => null, 'cells' => ['c1' => '', 'c2' => '']],
                ['id' => null, 'cells' => ['c1' => 'Pro', 'c2' => '20']],
            ],
        ]))->assertRedirect(route('admin.boards.table.edit', $board));

        $rows = $board->posts()->orderBy('sort_order')->get();
        $this->assertSame(['Basic', 'Pro'], $rows->pluck('title')->all());
        $this->assertSame(['c1' => 'Pro', 'c2' => '20'], $rows[1]->data);
        $this->assertSame('가격', $board->fresh()->columns[1]['label']);

        // 두 번째 저장: 첫 행 수정, 둘째 행 삭제, 새 행 추가, 열 삭제
        $this->actingAs($admin)->put(route('admin.boards.table.update', $board), $payload([
            'columns' => [['key' => 'c1', 'label' => '플랜']],
            'rows' => [
                ['id' => $rows[0]->id, 'cells' => ['c1' => 'Starter', 'c2' => 'dropped']],
                ['id' => null, 'cells' => ['c1' => 'New']],
            ],
        ]));

        $this->assertSame(['Starter', 'New'], $board->posts()->orderBy('sort_order')->pluck('title')->all());
        $this->assertSame(['c1' => 'Starter'], $board->posts()->orderBy('sort_order')->first()->data);
        $this->assertNull(Post::find($rows[1]->id));

        $this->actingAs($admin)->get(route('admin.boards.table.edit', $board))->assertOk()->assertSee('Starter');
    }

    public function test_table_editor_validates_and_rejects_non_table_boards(): void
    {
        $table = $this->board('pricing', BoardType::Table);
        $list = $this->board('notice', order: 2);
        $admin = $this->admin();

        $this->actingAs($admin)->put(route('admin.boards.table.update', $table), ['table' => json_encode(['columns' => [['key' => 'c1', 'label' => ''], ['key' => 'c2', 'label' => 'x']], 'rows' => []])])
            ->assertSessionHasErrors('table.columns.0.label');
        $this->actingAs($admin)->put(route('admin.boards.table.update', $table), ['table' => 'not json'])->assertSessionHasErrors('table');
        $this->actingAs($admin)->get(route('admin.boards.table.edit', $list))->assertNotFound();
    }
}
