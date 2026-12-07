<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * 관리자 로그인: ID(또는 이메일) + 비밀번호. 승인된(active) 관리자만 통과하고 분당 5회까지 시도할 수 있음
 */
class AuthLoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'ID 또는 이메일을 입력해 주세요.',
            'password.required' => '비밀번호를 입력해 주세요.',
        ];
    }

    /** 자격을 확인하고 로그인시킴. 실패하면 ValidationException (email 칸에 문구 표시) */
    public function authenticate(): void
    {
        $this->ensureNotRateLimited();

        $user = User::query()
            ->where(fn ($q) => $q->where('login_id', $this->string('email')->toString())->orWhere('email', $this->string('email')->toString()))
            ->where('role', UserRole::Admin)
            ->first();

        // 고객 계정이나 없는 계정도 같은 문구로 거절해 계정 존재 여부를 알려주지 않음
        if (! $user || ! $user->password || ! Hash::check($this->string('password')->toString(), $user->password)) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages(['email' => 'ID(이메일) 또는 비밀번호가 올바르지 않습니다.']);
        }

        if ($user->status === UserStatus::Pending) {
            throw ValidationException::withMessages(['email' => '승인 대기 중인 계정입니다. 기존 관리자가 승인하면 로그인할 수 있습니다.']);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages(['email' => '이용이 정지된 계정입니다. 다른 관리자에게 문의해 주세요.']);
        }

        RateLimiter::clear($this->throttleKey());
        Auth::guard('admin')->login($user, $this->boolean('remember'));
        $user->forceFill(['last_login_at' => now()])->save();
    }

    private function ensureNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "로그인 시도가 너무 많습니다. {$seconds}초 뒤에 다시 시도해 주세요.",
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')->toString()).'|'.$this->ip());
    }
}
