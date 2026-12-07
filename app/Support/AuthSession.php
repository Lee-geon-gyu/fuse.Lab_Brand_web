<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * 가드 하나만 로그아웃. 관리자(admin)·고객(web)이 세션 하나를 같이 쓰므로
 * 다른 가드가 로그인해 있으면 세션을 비우지 않고 ID·CSRF 토큰만 새로 만듦
 */
class AuthSession
{
    public const GUARDS = ['web', 'admin'];

    public static function logout(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();

        $othersLoggedIn = collect(self::GUARDS)
            ->reject(fn (string $other) => $other === $guard)
            ->contains(fn (string $other) => Auth::guard($other)->check());

        if ($othersLoggedIn) {
            $request->session()->migrate(true);
        } else {
            $request->session()->invalidate();
        }

        $request->session()->regenerateToken();
    }
}
