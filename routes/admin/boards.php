<?php

use App\Http\Controllers\Admin\BoardController;
use App\Http\Controllers\Admin\BoardTableController;
use Illuminate\Support\Facades\Route;

// 게시판 관리 (추가·이름 변경·순서·삭제) 와 표 게시판 편집
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/boards', [BoardController::class, 'index'])->name('boards.index');
    Route::post('/boards', [BoardController::class, 'store'])->name('boards.store');
    Route::put('/boards/{board}', [BoardController::class, 'update'])->name('boards.update');
    Route::delete('/boards/{board}', [BoardController::class, 'destroy'])->name('boards.destroy');
    Route::post('/boards/{board}/move', [BoardController::class, 'move'])->name('boards.move');

    Route::get('/boards/{board}/table', [BoardTableController::class, 'edit'])->name('boards.table.edit');
    Route::put('/boards/{board}/table', [BoardTableController::class, 'update'])->name('boards.table.update');
});
