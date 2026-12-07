<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 관리자 영역(/admin/*)의 기본 가드를 admin 으로 바꿈.
 * 이 안에서는 auth 미들웨어, Auth::user(), $request->user(), 정책이 모두 관리자 로그인 상태를 봄
 */
class UseAdminGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $previous = Auth::getDefaultDriver();
        Auth::shouldUse('admin');

        try {
            return $next($request);
        } finally {
            // 테스트처럼 한 프로세스에서 요청이 이어질 때 다음 요청에 admin 가드가 남지 않게 되돌림
            Auth::shouldUse($previous);
        }
    }
}
