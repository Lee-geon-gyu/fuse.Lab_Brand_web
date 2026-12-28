<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\AuthSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 고객 포털 접근: 사용 중(active)인 고객 계정만. 정지·승인 전 고객은 로그아웃시키고 로그인 화면에서 알림
 */
class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->role === UserRole::Customer, 403);

        if (! $user->isActive()) {
            $message = "{$user->status->label()} 상태의 계정입니다. 문의해 주세요.";
            AuthSession::logout($request, 'web');

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : redirect()->route('login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
