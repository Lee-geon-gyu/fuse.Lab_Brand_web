<?php

namespace App\View\Components\Customer;

use App\Enums\ReviewStatus;
use App\Models\Review;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/** 고객 서브내비 (이름·이메일, 프로젝트 현황 · 확인 요청 n · 산출물 · 견적 · 결제 · 계정 · 로그아웃) */
class Subnav extends Component
{
    /** 고객 응답을 기다리는 확인 요청 수 */
    public int $pending;

    /** @param  'project'|'account'  $active */
    public function __construct(public string $active = 'project')
    {
        $user = Auth::user();

        $this->pending = $user
            ? Review::query()
                ->where('status', ReviewStatus::Pending)
                ->whereHas('project', fn ($query) => $query->where('customer_id', $user->id))
                ->count()
            : 0;
    }

    public function render(): View
    {
        return view('components.customer.subnav');
    }
}
