<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AuthSignupRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 관리자 가입: 승인 코드를 확인하고 바로 로그인할 수 있는 관리자 계정을 만듦 */
class AuthSignupController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isAdmin() && $user->isActive()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.signup');
    }

    public function store(AuthSignupRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'login_id', 'password']));
        $user->role = UserRole::Admin;
        $user->status = UserStatus::Active;
        $user->save();

        return redirect()->route('admin.login')
            ->with('status', '가입이 완료되었습니다. 등록한 ID 로 로그인해 주세요.');
    }

    /** ID 중복확인 */
    public function idCheck(Request $request): JsonResponse
    {
        $id = (string) $request->query('login_id', '');

        if (! preg_match('/^[A-Za-z0-9_]{4,30}$/', $id)) {
            return response()->json(['available' => false, 'message' => 'ID 는 영문·숫자·밑줄(_) 4~30자로 입력해 주세요.']);
        }

        $taken = User::query()->where('login_id', $id)->exists();

        return response()->json([
            'available' => ! $taken,
            'message' => $taken ? '이미 사용 중인 ID 입니다.' : '사용 가능한 ID 입니다.',
        ]);
    }
}
