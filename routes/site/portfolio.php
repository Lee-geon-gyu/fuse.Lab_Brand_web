<?php

use App\Http\Controllers\Site\PortfolioController;
use Illuminate\Support\Facades\Route;

// 포트폴리오 목록 (?category=, 더보기 ?page=N&partial=1) · 상세
Route::get('/portfolio', [PortfolioController::class, 'index'])->middleware('track-visit')->name('portfolio.index');
Route::get('/portfolio/{portfolio:slug}', [PortfolioController::class, 'show'])->middleware('track-visit')->name('portfolio.show');
