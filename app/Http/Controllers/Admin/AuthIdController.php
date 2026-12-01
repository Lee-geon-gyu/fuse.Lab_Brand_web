<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AdminIdReminder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 관리자 ID 찾기: 승인된 관리자 계정의 이메일로 로그인 ID 를 보냄 */
class AuthIdController extends Controller
{
    public function request(): View
    {
        return view('admin.auth.forgot-id');
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['email' => ['required', 'string', 'email']],
            ['email.required' => '이메일을 입력해 주세요.', 'email.email' => '이메일 형식이 올바르지 않습니다.'],
        );

        $admin = User::query()
            ->where('email', $data['email'])
            ->where('role', UserRole::Admin->value)
            ->where('status', UserStatus::Active->value)
            ->first();

        $admin?->notify(new AdminIdReminder);

        // 등록 여부를 알려주지 않도록 결과와 상관없이 같은 문구
        return back()->with('status', '등록된 관리자 계정이면 ID 안내 메일이 곧 도착합니다.');
    }
}
