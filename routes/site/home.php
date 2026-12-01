<?php

use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\InquiryController;
use Illuminate\Support\Facades\Route;

// 메인 · 견적문의 접수
Route::get('/', [HomeController::class, 'index'])->middleware('track-visit')->name('home');
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:5,1')->name('inquiries.store');
