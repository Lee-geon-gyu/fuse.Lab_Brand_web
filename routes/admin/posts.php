<?php

use App\Http\Controllers\Admin\PostController;
use Illuminate\Support\Facades\Route;

// 게시판 글 목록·작성·수정·일괄 처리
Route::middleware(['auth', 'admin'])->prefix('posts')->name('posts.')->group(function () {
    Route::get('/', [PostController::class, 'index'])->name('index');
    Route::get('/create', [PostController::class, 'create'])->name('create');
    Route::post('/', [PostController::class, 'store'])->name('store');
    Route::post('/bulk', [PostController::class, 'bulk'])->name('bulk');
    Route::post('/images', [PostController::class, 'image'])->name('image');
    Route::get('/{post}/edit', [PostController::class, 'edit'])->name('edit')->whereNumber('post');
    Route::put('/{post}', [PostController::class, 'update'])->name('update')->whereNumber('post');
    Route::patch('/{post}/visibility', [PostController::class, 'visibility'])->name('visibility')->whereNumber('post');
    Route::delete('/{post}', [PostController::class, 'destroy'])->name('destroy')->whereNumber('post');
});
