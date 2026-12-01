<?php

namespace App\Http\Requests\Customer;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** 고객 로그인: 이메일·비밀번호 확인, 5회/분 제한, 관리자·비활성 계정 거부 */
class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => '이메일을 입력해 주세요.',
            'email.email' => '이메일 형식이 올바르지 않습니다.',
            'password.required' => '비밀번호를 입력해 주세요.',
        ];
    }

    /**
     * 인증된 고객을 돌려줌. 실패하면 ValidationException (이메일 칸에 표시)
     */
    public function authenticate(): User
    {
        $this->ensureIsNotRateLimited();

        $user = User::query()->where('email', Str::lower(trim($this->string('email')->toString())))->first();

        if (! $user || $user->password === null || ! Hash::check($this->string('password')->toString(), $user->password)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages(['email' => '이메일 또는 비밀번호가 올바르지 않습니다.']);
        }

        RateLimiter::clear($this->throttleKey());

        if ($user->isAdmin()) {
            throw ValidationException::withMessages(['email' => '관리자 계정입니다. 관리자 로그인 화면(/admin/login)에서 로그인해 주세요.']);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => "{$user->status->label()} 상태의 계정입니다. 문의해 주세요."]);
        }

        return $user;
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "로그인 시도가 너무 많습니다. {$seconds}초 뒤에 다시 시도해 주세요.",
        ])->status(429);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')->toString()).'|'.$this->ip());
    }
}
