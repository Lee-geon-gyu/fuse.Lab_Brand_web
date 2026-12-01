<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /** 메인에 노출할 포트폴리오 슬라이드 최대 개수 */
    private const STORY_LIMIT = 6;

    public function index(): View
    {
        $portfolios = Portfolio::query()
            ->published()
            ->ordered()
            ->whereHas('board', fn ($board) => $board->where('key', 'portfolio'))
            ->limit(self::STORY_LIMIT)
            ->get();

        return view('site.home.index', ['portfolios' => $portfolios]);
    }
}
