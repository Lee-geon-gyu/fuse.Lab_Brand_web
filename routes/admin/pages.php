<?php

use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PageSourceController;
use Illuminate\Support\Facades\Route;

// 서브페이지 관리: 목록·만들기·문구 다시 읽기·편집·삭제, Blade 소스 편집·백업 되돌리기
Route::middleware(['auth', 'admin'])->prefix('pages')->name('pages.')->group(function () {
    Route::get('/', [PageController::class, 'index'])->name('index');
    Route::post('/', [PageController::class, 'store'])->name('store');
    Route::post('sync-slots', [PageController::class, 'syncSlots'])->name('sync');
    Route::get('{page}/edit', [PageController::class, 'edit'])->whereNumber('page')->name('edit');
    Route::put('{page}', [PageController::class, 'update'])->whereNumber('page')->name('update');
    Route::delete('{page}', [PageController::class, 'destroy'])->whereNumber('page')->name('destroy');

    Route::put('{page}/source', [PageSourceController::class, 'update'])->whereNumber('page')->name('source.update');
    Route::post('{page}/source/{revision}/restore', [PageSourceController::class, 'restore'])
        ->whereNumber(['page', 'revision'])->name('source.restore');
});
