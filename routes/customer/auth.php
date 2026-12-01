<?php

use App\Http\Controllers\Customer\AuthLoginController;
use App\Http\Controllers\Customer\AuthPasswordController;
use App\Http\Controllers\Customer\AuthRegisterController;
use App\Http\Controllers\Customer\SocialLoginController;
use App\Services\Customer\SocialAuth;
use Illuminate\Support\Facades\Route;

// 고객 로그인 · 회원가입 · 비밀번호 찾기 · 간편 로그인 · 로그아웃
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthLoginController::class, 'create'])->middleware('track-visit')->name('login');
    Route::post('/login', [AuthLoginController::class, 'store']);

    Route::get('/register', [AuthRegisterController::class, 'create'])->middleware('track-visit')->name('register');
    Route::post('/register', [AuthRegisterController::class, 'store']);
    Route::post('/register/email-code', [AuthRegisterController::class, 'sendCode'])->middleware('throttle:10,1')->name('register.email-code');

    Route::get('/forgot-password', [AuthPasswordController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [AuthPasswordController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthPasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [AuthPasswordController::class, 'store'])->name('password.store');

    // 제공자 키가 .env 에 없으면 컨트롤러가 404
    Route::get('/auth/{provider}/redirect', [SocialLoginController::class, 'redirect'])
        ->whereIn('provider', array_keys(SocialAuth::PROVIDERS))->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialLoginController::class, 'callback'])
        ->whereIn('provider', array_keys(SocialAuth::PROVIDERS))->name('social.callback');
});

Route::post('/logout', [AuthLoginController::class, 'destroy'])->middleware('auth')->name('logout');
