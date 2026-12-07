<?php

namespace App\Http\Middleware;

use App\Support\AuthSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 승인된(active) 관리자만 통과. 그 외 로그인 사용자는 로그아웃시키고 관리자 로그인으로 보냄
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isAdmin() && $user->isActive()) {
            return $next($request);
        }

        if ($user) {
            AuthSession::logout($request, 'admin');
        }

        return $request->expectsJson()
            ? response()->json(['message' => '관리자 로그인이 필요합니다.'], 403)
            : redirect()->guest(route('admin.login'));
    }
}
