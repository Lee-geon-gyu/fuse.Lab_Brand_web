<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCustomer;
use App\Http\Middleware\PreventPrivateCache;
use App\Http\Middleware\ReplaceHistory;
use App\Http\Middleware\TrackVisit;
use App\Http\Middleware\UseAdminGuard;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'admin.guard' => UseAdminGuard::class,
            'customer' => EnsureUserIsCustomer::class,
            'track-visit' => TrackVisit::class,
        ]);

        // 개인 화면은 브라우저에 남기지 않고, 폼 저장은 방문 기록을 쌓지 않게 함
        $middleware->web(append: [PreventPrivateCache::class, ReplaceHistory::class]);

        // 로그인이 필요한 화면: 관리자 영역은 관리자 로그인, 그 외는 고객 로그인으로
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.login')
            : route('login'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('admin.dashboard')
            : route('customer.home'));

        // 관리자(admin)·고객(web) 가드 분리: auth 미들웨어보다 먼저 관리자 영역의 기본 가드를 admin 으로 바꿈
        $middleware->prependToPriorityList(AuthenticatesRequests::class, UseAdminGuard::class);

        // 배포 후 마이그레이션 호출은 토큰으로 보호하므로 CSRF 제외
        $middleware->validateCsrfTokens(except: ['_deploy/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
