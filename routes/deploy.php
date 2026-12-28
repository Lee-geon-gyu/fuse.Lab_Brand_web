<?php

use App\Http\Controllers\DeployController;
use Illuminate\Support\Facades\Route;

// 배포 후 마이그레이션·캐시 갱신 (DEPLOY_TOKEN 헤더 필요). 첫 배포에는 세션·캐시 테이블이 없으므로 web 미들웨어와 throttle 없이 bootstrap/app.php 에서 불러옴
Route::post('/_deploy/migrate', DeployController::class)->name('deploy.migrate');
