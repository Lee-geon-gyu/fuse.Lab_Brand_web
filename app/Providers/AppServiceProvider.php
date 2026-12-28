<?php

namespace App\Providers;

use App\Notifications\Customer\ResetPasswordMessage;
use App\Support\Slots;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Kakao\KakaoExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 요청마다 한 번만 문구를 읽음
        $this->app->scoped(Slots::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
        Paginator::defaultView('components.pagination');

        // 호스팅 앞단이 HTTPS 를 풀어 http 로 넘겨도 링크·이미지 주소는 https 로 만듦
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // 간편 로그인: 카카오 드라이버 등록, 비밀번호 설정·재설정 메일은 한국어 문구로
        Event::listen(SocialiteWasCalled::class, KakaoExtendSocialite::class);
        ResetPassword::toMailUsing(fn ($notifiable, string $token) => ResetPasswordMessage::make(
            route('password.reset', ['token' => $token, 'email' => $notifiable->getEmailForPasswordReset()]),
        ));
    }
}
