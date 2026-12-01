<?php

namespace App\Services\Customer;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialUser;

/** 간편 로그인(카카오·구글): 쓸 수 있는 제공자 판단, 소셜 계정 → 고객 계정 연결·생성 */
class SocialAuth
{
    /** 제공자 키 => 화면 이름 */
    public const PROVIDERS = ['kakao' => '카카오', 'google' => 'Google'];

    /** .env 에 키가 있는 제공자 키 목록 (버튼과 라우트가 이 목록만 씀) */
    public function enabled(): array
    {
        return array_values(array_filter(array_keys(self::PROVIDERS), $this->isEnabled(...)));
    }

    public function isEnabled(string $provider): bool
    {
        if (! isset(self::PROVIDERS[$provider])) {
            return false;
        }

        $config = config("services.{$provider}");

        // 카카오는 앱 설정에 따라 시크릿이 없을 수 있음. 구글은 둘 다 필요
        return filled($config['client_id'] ?? null) && ($provider === 'kakao' || filled($config['client_secret'] ?? null));
    }

    public function label(string $provider): string
    {
        return self::PROVIDERS[$provider] ?? $provider;
    }

    /**
     * 소셜 계정으로 고객을 찾거나 만든다
     * 이미 연결된 계정 → 그 고객, 같은 이메일의 고객 → 연결, 없으면 비밀번호 없는 고객 생성
     *
     * @throws SocialLoginException 관리자 이메일, 이메일 없음, 이용할 수 없는 계정
     */
    public function resolve(string $provider, SocialUser $social): User
    {
        $account = SocialAccount::query()
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $social->getId())
            ->first();

        $user = $account ? $account->user()->first() : $this->linkOrCreate($provider, $social);

        if ($user->isAdmin()) {
            throw new SocialLoginException('관리자 계정은 간편 로그인을 쓸 수 없습니다. 관리자 로그인 화면을 이용해 주세요.');
        }

        if (! $user->isActive()) {
            throw new SocialLoginException($user->status === UserStatus::Suspended
                ? '이용이 정지된 계정입니다. 문의해 주세요.'
                : '아직 승인되지 않은 계정입니다. 승인 뒤에 이용할 수 있습니다.');
        }

        return $user;
    }

    private function linkOrCreate(string $provider, SocialUser $social): User
    {
        $email = Str::lower(trim((string) $social->getEmail()));

        if ($email === '') {
            throw new SocialLoginException('이메일 정보를 받지 못했습니다. 이메일 제공에 동의했는지 확인하거나 이메일로 가입해 주세요.');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user?->isAdmin()) {
            throw new SocialLoginException('관리자 계정은 간편 로그인을 쓸 수 없습니다. 관리자 로그인 화면을 이용해 주세요.');
        }

        $user ??= User::query()->create([
            'name' => $this->displayName($social, $email),
            'email' => $email,
            'password' => null,
            'role' => UserRole::Customer,
            'status' => UserStatus::Active,
        ]);

        $user->socialAccounts()->create([
            'provider' => $provider,
            'provider_user_id' => (string) $social->getId(),
        ]);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }

    private function displayName(SocialUser $social, string $email): string
    {
        $name = trim((string) ($social->getName() ?: $social->getNickname()));

        return Str::limit($name !== '' ? $name : Str::before($email, '@'), 50, '');
    }
}
