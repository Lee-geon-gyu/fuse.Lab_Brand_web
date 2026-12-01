<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

// 관리자 대시보드 (?month=YYYY-MM 으로 집계 월 선택)
Route::get('/', DashboardController::class)->middleware(['auth', 'admin'])->name('dashboard');
