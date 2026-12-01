<?php

namespace App\Services\Customer;

use App\Mail\Customer\EmailCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * 회원가입 이메일 인증 코드: 6자리 숫자를 메일로 보내고(10분), 가입 때 맞는지 확인
 * 코드는 캐시에 HMAC 으로만 두고, 틀린 입력은 5회까지
 */
class RegisterEmailCode
{
    public const MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    /** 가입에 쓸 수 없는 이메일인가 (이미 비밀번호가 있는 계정, 관리자 계정). 비밀번호 없는 고객 계정은 가입으로 이어받을 수 있음 */
    public function isTaken(string $email): bool
    {
        $user = User::query()->where('email', $email)->first();

        return $user !== null && ($user->isAdmin() || $user->password !== null);
    }

    public function send(string $email): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->cacheKey($email), $this->digest($email, $code), now()->addMinutes(self::MINUTES));
        RateLimiter::clear($this->attemptKey($email));

        Mail::to($email)->send(new EmailCodeMail($code, self::MINUTES));
    }

    public function tooManyAttempts(string $email): bool
    {
        return RateLimiter::tooManyAttempts($this->attemptKey($email), self::MAX_ATTEMPTS);
    }

    public function verify(string $email, string $code): bool
    {
        if ($this->tooManyAttempts($email)) {
            return false;
        }

        $expected = Cache::get($this->cacheKey($email));

        if (is_string($expected) && hash_equals($expected, $this->digest($email, $code))) {
            return true;
        }

        RateLimiter::hit($this->attemptKey($email), self::MINUTES * 60);

        return false;
    }

    /** 가입이 끝나면 코드를 지움 */
    public function forget(string $email): void
    {
        Cache::forget($this->cacheKey($email));
        RateLimiter::clear($this->attemptKey($email));
    }

    private function digest(string $email, string $code): string
    {
        return hash_hmac('sha256', $email.'|'.$code, (string) config('app.key'));
    }

    private function cacheKey(string $email): string
    {
        return 'register-email-code:'.sha1($email);
    }

    private function attemptKey(string $email): string
    {
        return 'register-email-code-attempts:'.sha1($email);
    }
}
