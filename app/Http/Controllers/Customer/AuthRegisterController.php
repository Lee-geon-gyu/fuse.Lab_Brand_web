<?php

namespace App\Http\Controllers\Customer;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\EmailCodeRequest;
use App\Http\Requests\Customer\RegisterRequest;
use App\Models\User;
use App\Services\Customer\CustomerSession;
use App\Services\Customer\RegisterEmailCode;
use App\Services\Customer\SocialAuth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/** 고객 회원가입 (이메일 인증 코드 요청 포함) */
class AuthRegisterController extends Controller
{
    public function create(): View
    {
        return view('customer.auth.register', ['socialProviders' => array_keys(SocialAuth::PROVIDERS)]);
    }

    /** 인증 코드를 메일로 보냄 (같은 이메일은 분당 3회) */
    public function sendCode(EmailCodeRequest $request, RegisterEmailCode $codes): JsonResponse
    {
        $email = $request->validated('email');

        if ($codes->isTaken($email)) {
            return response()->json([
                'message' => '이미 가입된 이메일입니다. 로그인해 주세요.',
                'errors' => ['email' => ['이미 가입된 이메일입니다. 로그인해 주세요.']],
            ], 422);
        }

        $sent = RateLimiter::attempt('register-email-code-send:'.sha1($email), 3, fn () => $codes->send($email), 60);

        if (! $sent) {
            $message = '인증 코드를 너무 자주 요청했습니다. 잠시 뒤에 다시 시도해 주세요.';

            return response()->json(['message' => $message, 'errors' => ['email' => [$message]]], 429);
        }

        return response()->json(['message' => '인증 코드를 메일로 보냈습니다. '.RegisterEmailCode::MINUTES.'분 안에 입력해 주세요.']);
    }

    /** 가입. 관리자가 미리 만든 비밀번호 없는 고객 계정(프로젝트 연결됨)이면 그 계정을 이어받음 */
    public function store(RegisterRequest $request, RegisterEmailCode $codes, CustomerSession $session): RedirectResponse
    {
        $data = $request->validated();

        $attributes = [
            'name' => $data['name'],
            'password' => $data['password'],
            'phone' => $data['phone'],
            'company' => $data['company'] ?? null,
            'status' => UserStatus::Active,
            'marketing_agreed_at' => $request->boolean('marketing') ? now() : null,
        ];

        $user = User::query()->where('email', $data['email'])->first();

        if ($user) {
            $user->update($attributes);
        } else {
            $user = User::query()->create([...$attributes, 'email' => $data['email'], 'role' => UserRole::Customer]);
        }

        $user->forceFill(['email_verified_at' => now()])->save();

        $codes->forget($data['email']);
        $session->start($request, $user, true);

        return redirect()->intended(route('customer.home'))->with('status', '가입이 완료되었습니다.');
    }
}
