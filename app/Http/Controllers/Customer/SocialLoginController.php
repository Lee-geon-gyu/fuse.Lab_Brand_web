<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerSession;
use App\Services\Customer\SocialAuth;
use App\Services\Customer\SocialLoginException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/** 간편 로그인 (카카오 · 구글). 키가 없는 제공자의 callback 은 404, redirect 는 안내와 함께 로그인으로 */
class SocialLoginController extends Controller
{
    public function redirect(SocialAuth $social, string $provider): RedirectResponse
    {
        abort_unless(isset(SocialAuth::PROVIDERS[$provider]), 404);

        // 시안대로 버튼은 항상 보이므로, 키가 아직 없는 제공자는 안내와 함께 로그인 화면으로 돌려보냄
        if (! $social->isEnabled($provider)) {
            return $this->failed($social->label($provider).' 간편 로그인은 아직 준비 중입니다. 이메일로 로그인해 주세요.');
        }

        $driver = Socialite::driver($provider);

        if ($provider === 'kakao') {
            $driver->scopes(['profile_nickname', 'account_email']);
        }

        return $driver->redirect();
    }

    public function callback(Request $request, SocialAuth $social, CustomerSession $session, string $provider): RedirectResponse
    {
        abort_unless($social->isEnabled($provider), 404);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            report($e);

            return $this->failed('간편 로그인이 취소되었거나 실패했습니다. 다시 시도해 주세요.');
        }

        try {
            $user = $social->resolve($provider, $socialUser);
        } catch (SocialLoginException $e) {
            return $this->failed($e->getMessage());
        }

        $session->start($request, $user, true);

        return redirect()->intended(route('customer.home'));
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
