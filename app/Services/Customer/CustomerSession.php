<?php

namespace App\Services\Customer;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** 고객 로그인 확정: 로그인 처리, 세션 재생성, 마지막 로그인 시각 기록 */
class CustomerSession
{
    public function start(Request $request, User $user, bool $remember = false): void
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
    }
}
