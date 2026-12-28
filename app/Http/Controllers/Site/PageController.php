<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /** 관리자가 만든 페이지 출력. 비공개는 관리자만 미리보기, 없으면 404 */
    public function show(Request $request, string $slug): View
    {
        $page = Page::query()->where('kind', 'custom')->where('key', $slug)->firstOrFail();

        if (! $page->is_published) {
            // 사이트의 기본 가드는 고객(web)이라 관리자 가드를 지정해 확인
            $user = $request->user('admin');
            abort_unless($user?->isAdmin() && $user->isActive(), 404);
        }

        return view('site.pages.show', ['page' => $page]);
    }
}
