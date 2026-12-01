<?php

namespace App\Providers;

use App\Models\Page;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/**
 * 서브페이지 관리에서 붙인 CSS·JS 를 기존(Blade) 화면에도 적용.
 * 컨트롤러가 $page 를 넘기지 않는 화면은 현재 주소가 pages.path 와 맞을 때 layouts.site 에 $page 를 넣어 줌.
 * pages.path 의 {이름} 은 한 구간 와일드카드 (예: /portfolio/{portfolio})
 */
class PageServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('layouts.site', function (ViewContract $view): void {
            if (array_key_exists('page', $view->getData())) {
                return;
            }

            $page = $this->currentPage(request());
            if ($page !== null) {
                $view->with('page', $page);
            }
        });
    }

    private function currentPage(Request $request): ?Page
    {
        $path = '/'.ltrim($request->path(), '/');

        return Page::query()
            ->where('kind', 'blade')
            ->get()
            ->first(fn (Page $page): bool => $this->matches($page->path, $path));
    }

    private function matches(string $pattern, string $path): bool
    {
        if (! str_contains($pattern, '{')) {
            return $pattern === $path;
        }

        $regex = preg_replace('/\\\\\{[^}]+\\\\\}/', '[^/]+', preg_quote($pattern, '#'));

        return (bool) preg_match('#^'.$regex.'$#', $path);
    }
}
