<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;

/** 목록의 필터·검색·페이지를 기억해 상세·수정 화면의 되돌아갈 주소로 씀 (query 만 저장해 외부 주소가 들어갈 수 없음) */
trait RemembersList
{
    protected function rememberList(Request $request, string $route, array $extra = []): void
    {
        $query = array_filter($extra + $request->query(), fn ($value) => is_string($value) && $value !== '');

        $request->session()->put($this->listKey($route), $query);
    }

    /** $fallback 과 값이 다른 조건(다른 게시판 등)을 기억하고 있으면 $fallback 주소를 씀 */
    protected function listUrl(string $route, array $fallback = []): string
    {
        $query = session($this->listKey($route));

        if (! is_array($query) || array_diff_assoc(array_intersect_key($query, $fallback), $fallback) !== []) {
            $query = $fallback;
        }

        return route($route, $query);
    }

    protected function forgetList(string $route): void
    {
        session()->forget($this->listKey($route));
    }

    private function listKey(string $route): string
    {
        return 'admin.list.'.$route;
    }
}
