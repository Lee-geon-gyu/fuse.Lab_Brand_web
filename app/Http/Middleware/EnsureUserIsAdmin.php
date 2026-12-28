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

        $message = '관리자 로그인이 필요합니다.';
        if ($user) {
            AuthSession::logout($request, 'admin');
            $message = '사용할 수 없는 계정이라 로그아웃했습니다. 다른 관리자에게 문의해 주세요.';
        }

        return $request->expectsJson()
            ? response()->json(['message' => $message], 403)
            : redirect()->guest(route('admin.login'))->with('error', $user ? $message : null);
    }
}
