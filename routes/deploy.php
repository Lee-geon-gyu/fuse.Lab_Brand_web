<?php

use App\Http\Controllers\DeployController;
use Illuminate\Support\Facades\Route;

// 배포 후 마이그레이션·캐시 갱신 (DEPLOY_TOKEN 헤더 필요, CSRF 제외는 bootstrap/app.php)
Route::post('/_deploy/migrate', DeployController::class)->middleware('throttle:5,1')->name('deploy.migrate');
