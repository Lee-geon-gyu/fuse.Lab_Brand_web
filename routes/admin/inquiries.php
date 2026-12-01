<?php

use App\Http\Controllers\Admin\InquiryController;
use Illuminate\Support\Facades\Route;

// 견적문의 관리: 목록(+검색·상태 탭) / 상세 패널 / 상태·메모 저장 / 삭제(soft)
Route::middleware(['auth', 'admin'])->prefix('/inquiries')->name('inquiries.')->controller(InquiryController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{inquiry}', 'show')->whereNumber('inquiry')->name('show');
    Route::patch('/{inquiry}', 'update')->whereNumber('inquiry')->name('update');
    Route::delete('/{inquiry}', 'destroy')->whereNumber('inquiry')->name('destroy');
});
