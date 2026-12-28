<?php

namespace App\Http\Middleware;

use App\Support\AuthSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 로그인한 사람에게 준 HTML 과 로그인·가입 화면을 브라우저가 보관하지 않게 함.
 * 로그아웃 뒤 뒤로 가기로 개인 화면이 보이거나, 저장·승인 뒤 옛 상태가 보이는 것을 막음
 */
class PreventPrivateCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $isHtml = str_contains((string) $response->headers->get('Content-Type', 'text/html'), 'text/html');
        $isPrivate = $request->is('admin', 'admin/*', 'my', 'my/*', 'login', 'register', 'forgot-password', 'reset-password/*')
            || collect(AuthSession::GUARDS)->contains(fn (string $guard) => Auth::guard($guard)->check());

        if ($isHtml && $isPrivate) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
