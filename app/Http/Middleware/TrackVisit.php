<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * 사용자 사이트 방문 집계 (대시보드 Visitors)
 * 크론이 없으므로 일 단위 합계를 요청 시점에 바로 올림. 방문자는 하루짜리 쿠키로 구분
 */
class TrackVisit
{
    private const COOKIE = 'fl_visit';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $request->ajax() || $response->getStatusCode() !== 200 || $this->isBot($request)) {
            return $response;
        }

        $today = now()->toDateString();
        $isNewVisitor = $request->cookie(self::COOKIE) !== $today;

        DB::table('visit_stats')->upsert(
            [['date' => $today, 'visitors' => $isNewVisitor ? 1 : 0, 'page_views' => 1]],
            ['date'],
            ['visitors' => DB::raw('visitors + VALUES(visitors)'), 'page_views' => DB::raw('page_views + 1')],
        );

        if ($isNewVisitor) {
            $response->headers->setCookie(Cookie::make(self::COOKIE, $today, now()->endOfDay()->diffInMinutes() + 1));
        }

        return $response;
    }

    private function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|preview|monitor/i', (string) $request->userAgent());
    }
}
