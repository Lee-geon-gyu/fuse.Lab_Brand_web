<?php

use App\Http\Controllers\Admin\PortfolioController;
use Illuminate\Support\Facades\Route;

// 포트폴리오 목록·등록·수정·일괄 처리·순서 저장. {portfolio} 는 id 로 바인딩 (모델 기본 키는 slug)
Route::middleware(['auth', 'admin'])->prefix('portfolios')->name('portfolios.')->group(function () {
    Route::get('/', [PortfolioController::class, 'index'])->name('index');
    Route::get('/create', [PortfolioController::class, 'create'])->name('create');
    Route::post('/', [PortfolioController::class, 'store'])->name('store');
    Route::post('/bulk', [PortfolioController::class, 'bulk'])->name('bulk');
    Route::post('/reorder', [PortfolioController::class, 'reorder'])->name('reorder');
    Route::get('/{portfolio:id}/edit', [PortfolioController::class, 'edit'])->name('edit')->whereNumber('portfolio');
    Route::put('/{portfolio:id}', [PortfolioController::class, 'update'])->name('update')->whereNumber('portfolio');
    Route::patch('/{portfolio:id}/visibility', [PortfolioController::class, 'visibility'])->name('visibility')->whereNumber('portfolio');
    Route::delete('/{portfolio:id}', [PortfolioController::class, 'destroy'])->name('destroy')->whereNumber('portfolio');
});
