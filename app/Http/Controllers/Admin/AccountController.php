<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AdminAccountApproved;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** 관리자 계정 승인·정지. 가입 신청은 승인 대기(pending)로 들어오고 기존 관리자가 승인함 */
class AccountController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $status = UserStatus::tryFrom($request->string('status')->toString());

        $accounts = User::query()
            ->where('role', UserRole::Admin)
            ->when($status, fn ($query) => $query->where('status', $status))
            // 승인 대기를 맨 위로
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $counts = User::query()->where('role', UserRole::Admin)->toBase()
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.accounts.index', [
            'accounts' => $accounts,
            'activeStatus' => $status,
            'counts' => $counts,
            'total' => $counts->sum(),
        ]);
    }

    /** 승인 대기 계정을 승인하거나 정지된 계정을 다시 사용 상태로 */
    public function approve(User $account): RedirectResponse
    {
        abort_unless($account->isAdmin(), 404);

        if ($account->isActive()) {
            return back();
        }

        $wasPending = $account->status === UserStatus::Pending;
        $account->forceFill(['status' => UserStatus::Active])->save();

        if ($wasPending) {
            defer(fn () => $account->notify(new AdminAccountApproved));
        }

        return back()->with('status', "{$account->name} 님을 ".($wasPending ? '승인' : '다시 사용 상태로 변경').'했습니다.');
    }

    /** 이용 정지 (승인 대기 신청 거절 포함). 본인 계정은 정지할 수 없음 */
    public function suspend(Request $request, User $account): RedirectResponse
    {
        abort_unless($account->isAdmin(), 404);

        if ($account->is($request->user())) {
            return back()->with('error', '본인 계정은 정지할 수 없습니다.');
        }

        $account->forceFill(['status' => UserStatus::Suspended])->save();

        return back()->with('status', "{$account->name} 님을 이용 정지했습니다.");
    }
}
