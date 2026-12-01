<?php

use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\PortalController;
use App\Http\Controllers\Customer\PortalFileController;
use Illuminate\Support\Facades\Route;

// 마이페이지 (/my) · 산출물 내려받기 · 계정 설정
Route::middleware(['auth', 'customer'])->prefix('my')->name('customer.')->group(function () {
    Route::get('/', [PortalController::class, 'index'])->middleware('track-visit')->name('home');
    Route::get('files/{file}', PortalFileController::class)->name('files.download');

    Route::get('account', [AccountController::class, 'edit'])->middleware('track-visit')->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');
    Route::put('account/password', [AccountController::class, 'password'])->name('account.password');
});
