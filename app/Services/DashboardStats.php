<?php

namespace App\Services;

use App\Enums\InquiryStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\Inquiry;
use App\Models\Post;
use App\Models\User;
use App\Models\VisitStat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * 관리자 대시보드 집계. 크론이 없으므로 요청 시점에 쿼리하고,
 * 방문·챗봇 집계(여러 달 합산)는 10분 캐시, 문의·계정·최근 목록은 바로 읽음
 */
class DashboardStats
{
    /** Visitors 막대 그래프에 보여줄 개월 수 */
    public const CHART_MONTHS = 12;

    private const CACHE_MINUTES = 10;

    /** 요청한 달 문자열(YYYY-MM)을 달 시작 시각으로. 형식이 틀리거나 미래면 이번 달 */
    public function resolveMonth(?string $value): CarbonImmutable
    {
        $current = CarbonImmutable::now()->startOfMonth();

        if (! $value || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return $current;
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $value);

        return $month->greaterThan($current) ? $current : $month;
    }

    /** @return array<string, mixed> */
    public function overview(CarbonImmutable $month): array
    {
        $traffic = Cache::remember(
            'admin.dashboard.traffic.'.$month->format('Y-m'),
            now()->addMinutes(self::CACHE_MINUTES),
            fn () => $this->traffic($month),
        );

        $adminQuery = fn () => User::query()->where('role', UserRole::Admin);

        return [
            'month' => $month,
            'isCurrentMonth' => $month->equalTo(CarbonImmutable::now()->startOfMonth()),
            'traffic' => $traffic,
            'inquiriesThisMonth' => Inquiry::query()->whereBetween('created_at', [$month, $month->endOfMonth()])->count(),
            'inquiriesWaiting' => Inquiry::query()->where('status', InquiryStatus::Waiting)->count(),
            'admins' => [
                'total' => $adminQuery()->count(),
                'recentLogin' => $adminQuery()->where('last_login_at', '>=', now()->subDays(30))->count(),
                'pending' => $adminQuery()->where('status', UserStatus::Pending)->count(),
            ],
            'recentInquiries' => Inquiry::query()->latest('id')->limit(5)->get(),
            'recentPosts' => Post::query()->with('board')->latest('id')->limit(5)->get(),
        ];
    }

    /**
     * 선택한 달 기준 방문자·챗봇 수치
     *
     * @return array<string, mixed>
     */
    private function traffic(CarbonImmutable $month): array
    {
        $end = $month->endOfMonth();
        $chartStart = $month->subMonths(self::CHART_MONTHS - 1);

        $byMonth = VisitStat::query()
            ->whereBetween('date', [$chartStart->toDateString(), $end->toDateString()])
            ->selectRaw("DATE_FORMAT(`date`, '%Y-%m') as ym, SUM(visitors) as visitors")
            ->groupBy('ym')
            ->pluck('visitors', 'ym');

        $chart = [];
        for ($i = 0; $i < self::CHART_MONTHS; $i++) {
            $m = $chartStart->addMonths($i);
            $chart[] = ['label' => $m->format('m'), 'visitors' => (int) ($byMonth[$m->format('Y-m')] ?? 0)];
        }

        $visitors = $chart[self::CHART_MONTHS - 1]['visitors'];
        $previous = $chart[self::CHART_MONTHS - 2]['visitors'];

        $conversations = ChatbotConversation::query()->whereBetween('created_at', [$month, $end]);
        $conversationCount = (clone $conversations)->count();
        $converted = (clone $conversations)->where('converted', true)->count();

        return [
            'visitors' => $visitors,
            'previousVisitors' => $previous,
            // 지난달 방문이 없으면 비교할 수 없음(null)
            'visitorChange' => $previous > 0 ? round(($visitors - $previous) / $previous * 100, 1) : null,
            'chart' => $chart,
            'conversations' => $conversationCount,
            // 방문자 중 챗봇을 연 비율 (100% 를 넘지 않게)
            'chatbotRate' => $visitors > 0 ? min(100.0, round($conversationCount / $visitors * 100, 1)) : 0.0,
            'aiReplies' => ChatbotMessage::query()
                ->where('role', 'assistant')->where('source', 'ai')
                ->whereBetween('created_at', [$month, $end])->count(),
            'converted' => $converted,
            // 챗봇 대화 중 견적문의로 이어진 비율
            'conversionRate' => $conversationCount > 0 ? round($converted / $conversationCount * 100, 1) : 0.0,
        ];
    }
}
