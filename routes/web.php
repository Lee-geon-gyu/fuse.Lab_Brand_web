<?php

use Illuminate\Support\Facades\Route;

/*
 * 라우트는 영역 폴더 안에 기능별 파일로 나눔 (파일 이름 순으로 불러옴)
 * - routes/customer/*.php  고객 포털 (login, register, logout, social.*, customer.* = /my)
 * - routes/admin/*.php     관리자 콘솔 (/admin, 이름 admin.*)
 * - routes/deploy.php      배포 후 마이그레이션 (토큰 보호)
 * - routes/site/*.php      사용자 사이트. 방문 집계(track-visit)는 각 파일에서 화면 GET 라우트에 붙임
 */

$load = static function (string $dir): void {
    foreach (glob(__DIR__."/{$dir}/*.php") as $file) {
        require $file;
    }
};

$load('customer');

// 관리자 영역은 admin 가드로 고객(web)과 로그인 상태를 따로 가짐 (UseAdminGuard)
Route::prefix('admin')->name('admin.')->middleware('admin.guard')->group(fn () => $load('admin'));

require __DIR__.'/deploy.php';

$load('site');
