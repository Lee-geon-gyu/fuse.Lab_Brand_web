<?php

namespace App\Services\Customer;

use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectStep as Step;
use App\Enums\ReviewKind;
use App\Models\Project;
use App\Models\ProjectPayment;
use App\Models\ProjectStep;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** 마이페이지에 보여 줄 값 가공 (단계 타임라인, 오픈 D-day, 기한, 금액 등) */
class ProjectPortal
{
    private const SHORT = [1 => '계약', 2 => '기획', 3 => '와이어프레임', 4 => '디자인', 5 => '개발', 6 => '검수', 7 => '유지보수'];

    private const WEEKDAYS = ['일', '월', '화', '수', '목', '금', '토'];

    /** 지정이 없을 때 보여 줄 프로젝트: 진행 중 먼저, 없으면 가장 최근 것 */
    public function defaultProject(Collection $projects): ?Project
    {
        return $projects->firstWhere('status', ProjectStatus::Active) ?? $projects->last();
    }

    /**
     * 7단계 타임라인. 상태는 프로젝트의 현재 단계 기준(이전 완료 · 현재 · 이후 예정), 일자는 project_steps 에서
     *
     * @param  Collection<int, ProjectStep>  $steps  step_no 를 키로 한 단계 일정
     * @return list<array{state: string, no: string, title: string, date: string, check: string}>
     */
    public function phases(Project $project, Collection $steps, ?Review $pending): array
    {
        $current = $project->current_step->value;
        $allDone = $project->status === ProjectStatus::Done;

        return array_map(function (Step $step) use ($project, $steps, $pending, $current, $allDone) {
            $row = $steps->get($step->value);
            $state = $allDone || $step->value < $current ? 'done' : ($step->value === $current ? 'current' : 'upcoming');

            $date = match (true) {
                $step === Step::Maintenance => $this->maintenanceText($project),
                $state === 'done' => $this->day($row?->completed_on ?? $row?->ends_on),
                $state === 'current' => $row?->ends_on ? '~ '.$this->day($row->ends_on) : $this->day($row?->starts_on),
                default => $this->range($row?->starts_on, $row?->ends_on),
            };

            $check = match (true) {
                $state === 'current' && $pending !== null => '◆ 고객 컨펌 대기',
                default => match ($step->reviewKind()) {
                    ReviewKind::Document => '◆ 고객 확인',
                    ReviewKind::Design => '◆ 고객 컨펌',
                    ReviewKind::Final => '◆ 고객 최종 확인',
                    default => '',
                },
            };

            return [
                'state' => $state,
                'no' => str_pad((string) $step->value, 2, '0', STR_PAD_LEFT),
                'title' => $step->label(),
                'date' => $date,
                'check' => $check,
            ];
        }, Step::cases());
    }

    /** @return array{date: string, dday: string} */
    public function schedule(Project $project): array
    {
        $opens = $project->opens_on;

        if (! $opens) {
            return ['date' => '일정 협의 중', 'dday' => '오픈일이 정해지면 안내드립니다'];
        }

        $left = $this->daysUntil($opens);
        $opened = $project->status === ProjectStatus::Done || $project->current_step === Step::Maintenance;

        return [
            'date' => $opens->format('Y.m.d'),
            'dday' => match (true) {
                $opened && $left <= 0 => '오픈 완료',
                $left > 0 => "오픈까지 {$left}일",
                $left === 0 => '오늘 오픈',
                default => '오픈 일정 조율 중',
            },
        ];
    }

    /** 예: "디자인 단계 · 일정대로 진행 중" */
    public function statusLine(Project $project, Collection $steps): string
    {
        $stage = self::SHORT[$project->current_step->value].' 단계';

        $text = match ($project->status) {
            ProjectStatus::Done => '프로젝트 완료',
            ProjectStatus::Paused => '일시 보류 중',
            default => $this->isLate($project, $steps) ? '일정 확인 중' : '일정대로 진행 중',
        };

        return "{$stage} · {$text}";
    }

    /** 확인 요청의 기한 줄: "기한 11.21 (금) · D-2" */
    public function due(Review $review): ?string
    {
        if (! $review->due_on) {
            return null;
        }

        $left = $this->daysUntil($review->due_on);
        $dday = match (true) {
            $left > 0 => "D-{$left}",
            $left === 0 => 'D-DAY',
            default => 'D+'.abs($left),
        };

        return '기한 '.$review->due_on->format('m.d').' ('.self::WEEKDAYS[$review->due_on->dayOfWeek].') · '.$dday;
    }

    /** 확인 요청 이름: 제목에 버전이 이미 있으면 제목 그대로, 없으면 "시안 v2" 처럼 이어 붙임 */
    public function reviewLabel(Review $review): string
    {
        return Str::contains($review->title, $review->version) ? $review->title : trim($review->title.' '.$review->version);
    }

    /** 히어로 확인 요청 줄의 짧은 이름: 화면 리뷰는 "시안 v2", 나머지는 reviewLabel 과 같음 */
    public function rowLabel(Review $review): string
    {
        return $review->kind === ReviewKind::Design ? '시안 '.$review->version : $this->reviewLabel($review);
    }

    /** 확인 요청 안내 문구 */
    public function actionLead(Review $review, Project $project): string
    {
        $next = Step::tryFrom($project->current_step->value + 1);
        $nextText = $next ? sprintf('STEP %02d %s', $next->value, $next->label()) : '다음 단계';
        $nextText .= $this->josa($nextText, '이', '가');

        // 화면 이름의 앞부분만 모아 "메인 · 서브 페이지 시안이" 처럼 보여 줌
        $scope = $review->pages->map(fn ($page) => trim(Str::before($page->title, ' · ')))->filter()->unique()->implode(' · ');
        $design = ($scope !== '' ? "{$scope} 페이지 " : '').'시안이 올라왔습니다.';

        return match ($review->kind) {
            ReviewKind::Design => "{$design} 승인하면 {$nextText} 바로 시작되고, 수정이 필요하면 화면 위에 의견을 남겨주세요.",
            ReviewKind::Final => '오픈 전 최종 검수 요청입니다. 모든 화면을 확인하고 이상이 없으면 최종 승인해 주세요. 문제를 발견하면 바로 알려주실 수 있습니다.',
            default => "문서가 올라왔습니다. 내용을 확인하고 의견이 있으면 남겨주세요. 이상이 없으면 동의하고 서명하면 {$nextText} 시작됩니다.",
        };
    }

    /**
     * 조사 고르기: 마지막 글자에 받침이 있으면 $withFinal, 없으면 $without (숫자는 읽는 소리 기준)
     * 예: josa('v2', '을', '를') → '를'
     */
    public function josa(string $text, string $withFinal, string $without): string
    {
        $last = mb_substr(rtrim($text), -1);

        if ($last === '') {
            return $without;
        }

        if (ctype_digit($last)) {
            return in_array($last, ['0', '1', '3', '6', '7', '8'], true) ? $withFinal : $without;
        }

        $code = mb_ord($last);

        if ($code >= 0xAC00 && $code <= 0xD7A3) {
            return ($code - 0xAC00) % 28 === 0 ? $without : $withFinal;
        }

        return in_array(Str::lower($last), ['l', 'm', 'n'], true) ? $withFinal : $without;
    }

    /**
     * 결제 목록 한 줄씩: 라벨(금액 포함)과 상태 문구
     *
     * @param  Collection<int, ProjectPayment>  $payments
     * @return list<array{label: string, status: string, paid: bool}>
     */
    public function payments(Collection $payments): array
    {
        return $payments->map(fn (ProjectPayment $payment) => [
            'label' => $payment->label.'  ₩'.number_format($payment->amount),
            'paid' => $payment->status === PaymentStatus::Paid,
            'status' => $payment->status === PaymentStatus::Paid
                ? '납부 완료'.($payment->paid_on ? ' · '.$payment->paid_on->format('m.d') : '')
                : ($payment->due_note ?: '납부 예정'),
        ])->all();
    }

    /** 연락처 가림: 010-****-1234 */
    public function maskPhone(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if ($digits === '') {
            return '미등록';
        }

        if (strlen($digits) < 8) {
            return str_repeat('*', strlen($digits));
        }

        return substr($digits, 0, 3).'-****-'.substr($digits, -4);
    }

    /** 계정 구역의 세 줄: 로그인 계정, 알림 수신, 연락처 */
    public function accountSummary(User $user): array
    {
        $providers = $user->socialAccounts()->pluck('provider')
            ->map(fn (string $provider) => SocialAuth::PROVIDERS[$provider] ?? $provider);

        $login = collect($user->password !== null ? ['이메일'] : [])->merge($providers)->unique()->implode(' · ');

        $notify = collect([$user->notify_email ? '이메일' : null, $user->notify_kakao ? '카카오 알림톡' : null])->filter()->implode(' · ');

        return [
            'login' => $login ?: '이메일',
            'notify' => $notify ?: '수신 안 함',
            'phone' => $this->maskPhone($user->phone),
        ];
    }

    private function isLate(Project $project, Collection $steps): bool
    {
        $end = $steps->get($project->current_step->value)?->ends_on;

        return $end !== null && $end->isBefore(today());
    }

    private function maintenanceText(Project $project): string
    {
        $start = $project->maintenance_starts_on;
        $end = $project->maintenance_ends_on;

        if ($start && $end) {
            $months = max(1, (int) round($start->diffInMonths($end, true)));

            return "오픈 후 {$months}개월";
        }

        return '';
    }

    private function day(?CarbonInterface $date): string
    {
        return $date?->format('m.d') ?? '';
    }

    private function range(?CarbonInterface $from, ?CarbonInterface $to): string
    {
        if ($from && $to && ! $from->isSameDay($to)) {
            return $from->format('m.d').' – '.$to->format('m.d');
        }

        return $this->day($from ?? $to);
    }

    private function daysUntil(CarbonInterface $date): int
    {
        return (int) today()->diffInDays($date->copy()->startOfDay(), false);
    }
}
