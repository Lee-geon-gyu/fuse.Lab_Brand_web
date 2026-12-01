<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ForgotPasswordRequest;
use App\Http\Requests\Customer\ResetPasswordRequest;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** 비밀번호 찾기 · 재설정 (Laravel Password broker, 메일 링크) */
class AuthPasswordController extends Controller
{
    public function request(): View
    {
        return view('customer.auth.forgot-password');
    }

    /** 고객 계정에만 링크를 보냄. 가입 여부는 알려 주지 않고 같은 안내를 보여 줌 */
    public function email(ForgotPasswordRequest $request): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $request->validated('email'), 'role' => UserRole::Customer->value]);

        if ($status === Password::RESET_THROTTLED) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => '잠시 뒤에 다시 요청해 주세요. 메일이 오지 않았다면 스팸함도 확인해 주세요.']);
        }

        return back()->with('status', '입력한 이메일로 가입된 계정이 있다면 비밀번호 재설정 링크를 보냈습니다. 메일함을 확인해 주세요.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('customer.auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (CanResetPassword $user, string $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => '재설정 링크가 만료되었거나 올바르지 않습니다. 비밀번호 찾기를 다시 진행해 주세요.']);
        }

        return redirect()->route('login')->with('status', '비밀번호를 변경했습니다. 새 비밀번호로 로그인해 주세요. (관리자 계정은 관리자 로그인 화면에서 로그인합니다.)');
    }
}
