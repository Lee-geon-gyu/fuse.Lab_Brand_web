<?php

namespace App\Http\Controllers\Site;

use App\Enums\PortfolioCategory;
use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    /** 한 번에 보여 주는 항목 수 (3열 × 2줄) */
    private const PAGE_SIZE = 6;

    /** 더보기 한 번에 불러올 수 있는 최대 페이지 */
    private const MAX_PAGE = 50;

    /** 상세의 '목록으로' 가 쓰는 직전 목록 조건 */
    private const LIST_KEY = 'portfolio.list';

    /**
     * 목록. 두 게시판(portfolio · portfolio-sub)의 공개 항목을 모두 보여 준다.
     * ?partial=1&page=N 이면 N 페이지 항목만 HTML 조각으로 돌려준다 (더보기)
     */
    public function index(Request $request): View|Response
    {
        $category = PortfolioCategory::tryFrom((string) $request->query('category'));
        $page = min(self::MAX_PAGE, max(1, $request->integer('page', 1)));

        $request->session()->put(self::LIST_KEY, ['category' => $category?->value, 'page' => $page]);

        $query = Portfolio::query()
            ->published()
            ->ordered()
            ->when($category, fn ($q) => $q->whereJsonContains('categories', $category->value));

        if ($request->boolean('partial')) {
            [$items, $hasMore] = $this->slice($query, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE);

            return response(view('site.portfolio._items', ['items' => $items, 'start' => ($page - 1) * self::PAGE_SIZE]))
                ->header('X-Has-More', $hasMore ? '1' : '0');
        }

        // 첫 화면은 1 ~ N 페이지를 한 번에 (새로고침해도 불러온 만큼 유지)
        [$items, $hasMore] = $this->slice($query, 0, $page * self::PAGE_SIZE);

        return view('site.portfolio.index', [
            'items' => $items,
            'hasMore' => $hasMore,
            'currentPage' => $page,
            'category' => $category,
            'filters' => PortfolioCategory::cases(),
        ]);
    }

    /** 상세. 숨김(is_published=false)·삭제 항목은 404 */
    public function show(Request $request, Portfolio $portfolio): View
    {
        abort_unless($portfolio->is_published, 404);

        // 순번 · 다음 프로젝트 (목록 노출 순서 기준, 마지막이면 처음으로)
        $ids = Portfolio::query()->published()->ordered()->pluck('id')->all();
        $position = array_search($portfolio->id, $ids, true);
        $nextId = count($ids) > 1 ? $ids[($position + 1) % count($ids)] : null;

        // 검증해 둔 값으로만 주소를 만들어 외부 주소가 끼어들 수 없음
        $list = $request->session()->get(self::LIST_KEY, []);
        $backUrl = route('portfolio.index', array_filter([
            'category' => $list['category'] ?? null,
            'page' => ($list['page'] ?? 1) > 1 ? $list['page'] : null,
        ])).'#works';

        return view('site.portfolio.show', [
            'backUrl' => $backUrl,
            'portfolio' => $portfolio,
            'position' => $position + 1,
            'total' => count($ids),
            'next' => $nextId ? Portfolio::find($nextId) : null,
            'nextPosition' => $nextId ? array_search($nextId, $ids, true) + 1 : null,
            'description' => Str::limit(preg_replace('/\s+/u', ' ', (string) $portfolio->overview), 150),
        ]);
    }

    /** offset 부터 limit 개와 다음 항목이 더 있는지 (limit+1 개를 읽어 판단) */
    private function slice($query, int $offset, int $limit): array
    {
        $rows = $query->offset($offset)->limit($limit + 1)->get();

        return [$rows->take($limit), $rows->count() > $limit];
    }
}
