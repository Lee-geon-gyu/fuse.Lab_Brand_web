<?php

use App\Http\Controllers\Site\PageController;
use Illuminate\Support\Facades\Route;

// 관리자가 만든 서브페이지 (공개 상태만. 비공개는 관리자 미리보기)
Route::get('/page/{slug}', [PageController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->middleware('track-visit')
    ->name('pages.show');
