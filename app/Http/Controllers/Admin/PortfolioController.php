<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BoardType;
use App\Enums\PortfolioCategory;
use App\Http\Controllers\Admin\Concerns\RemembersList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PortfolioBulkRequest;
use App\Http\Requests\Admin\PortfolioReorderRequest;
use App\Http\Requests\Admin\PortfolioRequest;
use App\Http\Requests\Admin\PostVisibilityRequest;
use App\Models\Board;
use App\Models\Portfolio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** 포트폴리오(portfolio · portfolio-sub 게시판) 목록 · 등록 · 수정 · 삭제 · 순서 */
class PortfolioController extends Controller
{
    use RemembersList;

    private const IMAGES = ['thumbnail', 'hero', 'detail'];

    public function index(Request $request): View
    {
        $boards = $this->portfolioBoards();
        $board = $boards->firstWhere('key', $request->query('board', 'portfolio')) ?? $boards->first();
        abort_unless($board, 404);

        $category = PortfolioCategory::tryFrom((string) $request->query('category'));

        $base = $board->portfolios();
        $counts = ['all' => (clone $base)->count()];
        foreach (PortfolioCategory::cases() as $case) {
            $counts[$case->value] = (clone $base)->whereJsonContains('categories', $case->value)->count();
        }

        $items = $board->portfolios()
            ->when($category, fn ($q) => $q->whereJsonContains('categories', $category->value))
            ->ordered()
            ->get();

        $this->rememberList($request, 'admin.portfolios.index', ['board' => $board->key]);

        return view('admin.portfolios.index', [
            'boards' => $boards,
            'board' => $board,
            'category' => $category,
            'counts' => $counts,
            'items' => $items,
        ]);
    }

    public function create(Request $request): View
    {
        $boards = $this->portfolioBoards();
        $portfolio = new Portfolio(['is_published' => true, 'categories' => []]);
        $portfolio->setRelation('board', $boards->firstWhere('key', $request->query('board')) ?? $boards->first());

        return view('admin.portfolios.form', ['portfolio' => $portfolio, 'boards' => $boards, 'listUrl' => $this->portfolioListUrl($portfolio->board)]);
    }

    public function store(PortfolioRequest $request): RedirectResponse
    {
        $portfolio = new Portfolio;
        $portfolio->slug = $this->uniqueSlug($request->validated('title'));
        $portfolio->sort_order = (int) Portfolio::withTrashed()->max('sort_order') + 1;
        $this->persist($portfolio, $request);

        return redirect()->route('admin.portfolios.edit', $portfolio)->with('status', '포트폴리오를 등록했습니다.');
    }

    public function edit(Portfolio $portfolio): View
    {
        return view('admin.portfolios.form', ['portfolio' => $portfolio->load('board'), 'boards' => $this->portfolioBoards(), 'listUrl' => $this->portfolioListUrl($portfolio->board)]);
    }

    public function update(PortfolioRequest $request, Portfolio $portfolio): RedirectResponse
    {
        $this->persist($portfolio, $request);

        return redirect()->route('admin.portfolios.edit', $portfolio)->with('status', '저장했습니다.');
    }

    public function destroy(Portfolio $portfolio): RedirectResponse
    {
        $board = $portfolio->board;
        $portfolio->delete();

        return redirect($this->portfolioListUrl($board))->with('status', '포트폴리오를 삭제했습니다.');
    }

    public function visibility(PostVisibilityRequest $request, Portfolio $portfolio): JsonResponse
    {
        $portfolio->update(['is_published' => $request->boolean('visible')]);

        return response()->json(['visible' => $portfolio->is_published]);
    }

    public function bulk(PortfolioBulkRequest $request): RedirectResponse
    {
        $items = Portfolio::query()->whereIn('id', $request->validated('selected'))->get();
        $action = $request->validated('action');

        foreach ($items as $item) {
            $action === 'delete' ? $item->delete() : $item->update(['is_published' => $action === 'show']);
        }

        $label = ['show' => '노출', 'hide' => '숨김', 'delete' => '삭제'][$action];

        return back()->with('status', "{$items->count()}건을 {$label} 처리했습니다.");
    }

    /**
     * 화면에 보인 순서대로 저장. 공개 목록이 두 게시판을 한 순번으로 보여 주므로 보이지 않은 항목(다른 분류·게시판)의 자리는
     * 그대로 두고 보인 항목끼리만 자리를 바꾼 뒤 전체를 1..n 으로 다시 매김
     */
    public function reorder(PortfolioReorderRequest $request): RedirectResponse
    {
        $order = array_map('intval', $request->validated('order'));
        $board = Portfolio::query()->whereKey($order[0])->first()?->board_id;
        abort_unless($board, 422);

        $boardIds = Portfolio::query()->where('board_id', $board)->pluck('id')->all();
        $all = Portfolio::query()->ordered()->pluck('id')->all();
        $moved = array_values(array_intersect($order, $boardIds));
        $queue = $moved;

        $result = array_map(function ($id) use ($moved, &$queue) {
            return in_array($id, $moved, true) ? array_shift($queue) : $id;
        }, $all);

        DB::transaction(function () use ($result) {
            foreach ($result as $position => $id) {
                Portfolio::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return back()->with('status', '순서를 저장했습니다.');
    }

    private function persist(Portfolio $portfolio, PortfolioRequest $request): void
    {
        $data = $request->validated();

        $portfolio->fill([
            'board_id' => Board::where('key', $data['board'])->value('id'),
            'title' => $data['title'],
            'project_name' => $data['project_name'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'categories' => array_values(array_unique($data['categories'])),
            'client' => $data['client'] ?? null,
            'type' => $data['type'] ?? null,
            'period' => $data['period'] ?? null,
            'site_url' => $data['site_url'] ?? null,
            'overview' => $data['overview'],
            'subtitle' => $data['subtitle'] ?? null,
            'headline' => $data['headline'] ?? null,
            'tagline' => $data['tagline'] ?? null,
            'lead' => $data['lead'] ?? null,
            'keywords' => $this->splitKeywords($data['keywords'] ?? null),
            'screen_caption' => $data['screen_caption'] ?? null,
        ]);

        foreach (self::IMAGES as $field) {
            $column = $field.'_path';
            $old = $portfolio->{$column};

            if ($request->boolean('remove_'.$field) && $old) {
                Storage::disk('public')->delete($old);
                $portfolio->{$column} = $old = null;
            }
            if ($file = $request->file($field)) {
                if ($old) {
                    Storage::disk('public')->delete($old);
                }
                $portfolio->{$column} = $file->store('portfolios/'.$field, 'public');
            }
        }

        $portfolio->save();
    }

    /** 쉼표·줄바꿈으로 나눈 키워드 목록 */
    private function splitKeywords(?string $raw): ?array
    {
        $list = array_values(array_filter(array_map('trim', preg_split('/[,\n]/', (string) $raw))));

        return $list ?: null;
    }

    /** 제목에서 영문·숫자만 뽑아 slug 를 만들고(한글뿐이면 id 기반), 겹치면 -2, -3 … 을 붙임 */
    private function uniqueSlug(string $title): string
    {
        $base = Str::slug(preg_replace('/[^\x20-\x7E]+/u', ' ', $title));
        if ($base === '') {
            $base = 'project-'.((int) Portfolio::withTrashed()->max('id') + 1);
        }

        $slug = $base;
        for ($n = 2; Portfolio::withTrashed()->where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    private function portfolioListUrl(?Board $board): string
    {
        return $this->listUrl('admin.portfolios.index', $board ? ['board' => $board->key] : []);
    }

    private function portfolioBoards()
    {
        return Board::query()->where('type', BoardType::Portfolio->value)->orderBy('sort_order')->orderBy('id')->get();
    }
}
