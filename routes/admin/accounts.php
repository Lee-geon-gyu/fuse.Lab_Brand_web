<?php

use App\Http\Controllers\Admin\AccountController;
use Illuminate\Support\Facades\Route;

// 관리자 계정 승인·정지 (가입 신청은 승인 대기 상태로 들어옴)
Route::middleware(['auth', 'admin'])->prefix('/accounts')->name('accounts.')->controller(AccountController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/{account}/approve', 'approve')->whereNumber('account')->name('approve');
    Route::post('/{account}/suspend', 'suspend')->whereNumber('account')->name('suspend');
});
