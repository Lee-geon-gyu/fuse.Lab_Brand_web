<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuthPasswordResetRequest;
use App\Models\User;
use App\Notifications\AdminResetPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** 관리자 비밀번호 찾기: 승인된 관리자 계정에만 재설정 메일을 보냄 */
class AuthPasswordController extends Controller
{
    public function request(): View
    {
        return view('admin.auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(
            ['email' => ['required', 'string', 'email']],
            ['email.required' => '이메일을 입력해 주세요.', 'email.email' => '이메일 형식이 올바르지 않습니다.'],
        );

        Password::sendResetLink(
            $this->credentials($request->string('email')->toString()),
            fn (User $user, string $token) => $user->notify(new AdminResetPassword($token)),
        );

        // 등록 여부를 알려주지 않도록 결과와 상관없이 같은 문구
        return back()->with('status', '등록된 관리자 계정이면 비밀번호 재설정 메일이 곧 도착합니다.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('admin.auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function update(AuthPasswordResetRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $this->credentials($request->string('email')->toString()) + $request->only('password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => '재설정 링크가 만료되었거나 올바르지 않습니다. 비밀번호 찾기를 다시 진행해 주세요.']);
        }

        return redirect()->route('admin.login')->with('status', '비밀번호를 변경했습니다. 새 비밀번호로 로그인해 주세요.');
    }

    /** 재설정 대상은 승인된 관리자 계정으로 한정 */
    private function credentials(string $email): array
    {
        return ['email' => $email, 'role' => UserRole::Admin->value, 'status' => UserStatus::Active->value];
    }
}
