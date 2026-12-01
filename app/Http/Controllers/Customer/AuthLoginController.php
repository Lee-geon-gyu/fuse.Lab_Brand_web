<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\LoginRequest;
use App\Services\Customer\CustomerSession;
use App\Services\Customer\SocialAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** 고객 로그인 · 로그아웃 */
class AuthLoginController extends Controller
{
    public function create(): View
    {
        return view('customer.auth.login', ['socialProviders' => array_keys(SocialAuth::PROVIDERS)]);
    }

    public function store(LoginRequest $request, CustomerSession $session): RedirectResponse
    {
        $session->start($request, $request->authenticate(), $request->boolean('remember'));

        return redirect()->intended(route('customer.home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
