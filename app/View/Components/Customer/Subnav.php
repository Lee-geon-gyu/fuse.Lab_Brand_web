<?php

namespace App\View\Components\Customer;

use App\Enums\ReviewStatus;
use App\Models\Project;
use App\Models\Review;
use App\Services\Customer\ProjectPortal;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/** 고객 서브내비 (이름·이메일, 프로젝트 현황 · 확인 요청 n · 산출물 · 견적 · 결제 · 계정 · 로그아웃) */
class Subnav extends Component
{
    /** 마지막으로 본 프로젝트를 담는 세션 키 */
    private const SESSION_KEY = 'portal.project';

    /** 고객 응답을 기다리는 확인 요청 수 */
    public int $pending = 0;

    public bool $hasProject = false;

    /** 보던 프로젝트의 마이페이지 */
    public string $homeUrl;

    /** 대기 중인 확인 요청이 있는 프로젝트의 확인 요청 구역 */
    public string $reviewUrl;

    /** @param  'project'|'account'  $active */
    public function __construct(ProjectPortal $portal, public string $active = 'project')
    {
        $user = Auth::user();
        $projects = $user ? $user->projects()->orderBy('id')->get() : collect();
        // 지워졌거나 남의 것이 된 번호는 기본 프로젝트로 돌아감
        $current = $projects->firstWhere('id', session(self::SESSION_KEY)) ?? $portal->defaultProject($projects);

        $counts = Review::query()
            ->where('status', ReviewStatus::Pending)
            ->whereIn('project_id', $projects->pluck('id'))
            ->orderBy('project_id')
            ->pluck('project_id')
            ->countBy();
        $target = $current && $counts->has($current->id) ? $current->id : $counts->keys()->first();

        $url = fn (?int $id) => route('customer.home', $id && $projects->count() > 1 ? ['project' => $id] : []);

        $this->hasProject = $projects->isNotEmpty();
        $this->pending = $counts->sum();
        $this->homeUrl = $url($current?->id);
        $this->reviewUrl = $url($target ?? $current?->id).'#review';
    }

    public static function remember(Project $project): void
    {
        session()->put(self::SESSION_KEY, $project->id);
    }

    public function render(): View
    {
        return view('components.customer.subnav');
    }
}
