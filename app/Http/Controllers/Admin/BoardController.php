<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BoardType;
use App\Http\Controllers\Admin\Concerns\RemembersList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BoardRenameRequest;
use App\Http\Requests\Admin\BoardRequest;
use App\Models\Board;
use App\Services\ContentFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** 게시판 관리: 추가 · 이름 변경 · 순서 이동 · 삭제 */
class BoardController extends Controller
{
    use RemembersList;

    public function index(): View
    {
        $boards = Board::query()
            ->withCount(['posts', 'portfolios'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.boards.index', ['boards' => $boards]);
    }

    public function store(BoardRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $type = BoardType::from($data['type']);

        Board::create([
            'key' => $data['key'],
            'name' => $data['name'],
            'type' => $type,
            // 표 게시판은 기본 두 열로 시작하고 표 편집에서 바꿈
            'columns' => $type === BoardType::Table
                ? [['key' => 'c1', 'label' => '항목'], ['key' => 'c2', 'label' => '내용']]
                : null,
            'is_system' => false,
            'sort_order' => (int) Board::max('sort_order') + 1,
        ]);

        return redirect()->route('admin.boards.index')->with('status', "게시판 '{$data['name']}' 을(를) 추가했습니다.");
    }

    public function update(BoardRenameRequest $request, Board $board): RedirectResponse
    {
        $board->update(['name' => $request->validated('name')]);

        return redirect()->route('admin.boards.index')->with('status', '이름을 저장했습니다.');
    }

    public function destroy(Board $board): RedirectResponse
    {
        if ($board->is_system) {
            return redirect()->route('admin.boards.index')
                ->withErrors(['board' => "'{$board->name}' 은(는) 사이트에 고정으로 쓰여 삭제할 수 없습니다."]);
        }

        // 글(휴지통 포함)·첨부·표 행은 함께 지워짐. 파일은 먼저 정리
        DB::transaction(function () use ($board) {
            ContentFiles::purgeBoard($board);
            $board->delete();
        });

        $this->forgetList('admin.posts.index');
        $this->forgetList('admin.portfolios.index');

        return redirect()->route('admin.boards.index')->with('status', "게시판 '{$board->name}' 을(를) 삭제했습니다.");
    }

    /** 한 칸 위/아래로. 순서 값이 겹쳐 있어도 되도록 전체를 1..n 으로 다시 매김 */
    public function move(Request $request, Board $board): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        $ids = Board::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all();
        $index = array_search($board->id, $ids, true);
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if (isset($ids[$target])) {
            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $position => $id) {
                Board::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return redirect()->route('admin.boards.index');
    }
}
