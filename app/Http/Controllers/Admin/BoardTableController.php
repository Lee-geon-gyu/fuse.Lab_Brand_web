<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BoardType;
use App\Enums\PostStatus;
use App\Http\Controllers\Admin\Concerns\RemembersList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BoardTableRequest;
use App\Models\Board;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** 표(table) 게시판 편집: 열 정의는 boards.columns, 행은 posts.data 에 저장 */
class BoardTableController extends Controller
{
    use RemembersList;

    public function edit(Board $board): View
    {
        $this->ensureTable($board);

        $rows = $board->posts()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Post $post) => ['id' => $post->id, 'cells' => (object) ($post->data ?? [])])
            ->values();

        return view('admin.boards.table', [
            'board' => $board,
            'table' => $this->oldTable() ?? ['columns' => $board->columns ?? [], 'rows' => $rows],
            'listUrl' => $this->listUrl('admin.posts.index'),
        ]);
    }

    public function update(BoardTableRequest $request, Board $board): RedirectResponse
    {
        $this->ensureTable($board);

        $table = $request->validated('table');
        $columns = collect($table['columns'])->map(fn ($c) => ['key' => $c['key'], 'label' => trim($c['label'])])->values();
        $keys = $columns->pluck('key')->all();

        DB::transaction(function () use ($board, $table, $columns, $keys) {
            $board->update(['columns' => $columns->all()]);

            $existing = $board->posts()->get()->keyBy('id');
            $kept = [];
            $position = 0;

            foreach ($table['rows'] as $row) {
                // 열에 없는 키는 버리고, 모든 칸이 빈 행은 저장하지 않음
                $cells = [];
                foreach ($keys as $key) {
                    $cells[$key] = trim((string) ($row['cells'][$key] ?? ''));
                }
                if (collect($cells)->every(fn ($v) => $v === '')) {
                    continue;
                }

                $attributes = [
                    'title' => Str::limit(collect($cells)->first(fn ($v) => $v !== '') ?? '', 250, ''),
                    'data' => $cells,
                    'sort_order' => ++$position,
                ];

                $post = isset($row['id']) ? $existing->get($row['id']) : null;
                if ($post) {
                    $post->update($attributes);
                } else {
                    $post = $board->posts()->create($attributes + [
                        'user_id' => auth()->id(),
                        'status' => PostStatus::Published,
                        'published_at' => now(),
                    ]);
                }
                $kept[] = $post->id;
            }

            $board->posts()->whereNotIn('id', $kept)->get()->each->delete();
        });

        return redirect()->route('admin.boards.table.edit', $board)->with('status', '표를 저장했습니다.');
    }

    /** 검증에 실패해 돌아온 경우 입력하던 표를 되살림 */
    private function oldTable(): ?array
    {
        $old = json_decode((string) session()->getOldInput('table'), true);
        if (! is_array($old['columns'] ?? null) || ! is_array($old['rows'] ?? null)) {
            return null;
        }

        return [
            'columns' => array_values($old['columns']),
            'rows' => array_map(fn ($row) => ['id' => $row['id'] ?? null, 'cells' => (object) ($row['cells'] ?? [])], array_values($old['rows'])),
        ];
    }

    private function ensureTable(Board $board): void
    {
        abort_unless($board->type === BoardType::Table, 404);
    }
}
