<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\AuthIdController;
use App\Http\Controllers\Admin\AuthPasswordController;
use App\Http\Controllers\Admin\AuthSignupController;
use Illuminate\Support\Facades\Route;

// 관리자 로그인 · 로그아웃 · 회원가입(승인제) · ID 찾기 · 비밀번호 재설정. 이름은 admin.* (라우트 파일 prefix)
Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'create')->name('login');
    Route::post('/login', 'store')->name('login.store');
    Route::post('/logout', 'destroy')->middleware('auth')->name('logout');
});

Route::controller(AuthSignupController::class)->group(function () {
    Route::get('/signup', 'create')->name('signup');
    Route::post('/signup', 'store')->middleware('throttle:10,1,admin-signup')->name('signup.store');
    Route::get('/signup/id-check', 'idCheck')->middleware('throttle:30,1,admin-id-check')->name('signup.id-check');
});

Route::controller(AuthIdController::class)->prefix('/id')->name('id.')->group(function () {
    Route::get('/forgot', 'request')->name('request');
    Route::post('/forgot', 'email')->middleware('throttle:5,1,admin-id-email')->name('email');
});

Route::controller(AuthPasswordController::class)->prefix('/password')->name('password.')->group(function () {
    Route::get('/forgot', 'request')->name('request');
    Route::post('/forgot', 'email')->middleware('throttle:5,1,admin-password-email')->name('email');
    Route::get('/reset/{token}', 'reset')->name('reset');
    Route::post('/reset', 'update')->middleware('throttle:5,1,admin-password-update')->name('update');
});
