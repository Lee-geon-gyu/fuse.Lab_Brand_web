<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AccountPasswordRequest;
use App\Http\Requests\Customer\AccountUpdateRequest;
use App\Services\Customer\SocialAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 계정 설정 (/my/account): 프로필 · 알림 · 비밀번호 */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();

        return view('customer.account.edit', [
            'user' => $user,
            'hasPassword' => $user->password !== null,
            'linked' => $user->socialAccounts()->pluck('provider')->map(fn (string $provider) => SocialAuth::PROVIDERS[$provider] ?? $provider)->all(),
        ]);
    }

    public function update(AccountUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'notify_email' => $request->boolean('notify_email'),
            'notify_kakao' => $request->boolean('notify_kakao'),
            // 이미 동의한 계정은 동의 시각을 유지
            'marketing_agreed_at' => $request->boolean('marketing') ? ($user->marketing_agreed_at ?? now()) : null,
        ]);

        return redirect()->route('customer.account.edit')->with('status', '계정 정보를 저장했습니다.');
    }

    public function password(AccountPasswordRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);

        return redirect()->route('customer.account.edit')->with('status', '비밀번호를 변경했습니다.');
    }
}
