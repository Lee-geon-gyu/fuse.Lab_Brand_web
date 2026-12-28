<?php

use App\Http\Controllers\Site\LegalController;
use Illuminate\Support\Facades\Route;

// 이용약관 · 개인정보 수집·이용
Route::get('/privacy', [LegalController::class, 'privacy'])->middleware('track-visit')->name('privacy');
Route::get('/terms', [LegalController::class, 'terms'])->middleware('track-visit')->name('terms');
