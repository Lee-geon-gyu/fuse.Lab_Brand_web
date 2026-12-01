<?php

use App\Http\Controllers\Admin\ChatbotController;
use Illuminate\Support\Facades\Route;

// 챗봇 설정 (외형·말투·환영 메시지 / AI 연동)
Route::middleware(['auth', 'admin'])->prefix('chatbot')->name('chatbot.')->group(function () {
    Route::get('/', [ChatbotController::class, 'edit'])->name('edit');
    Route::put('/', [ChatbotController::class, 'update'])->name('update');
    Route::delete('/', [ChatbotController::class, 'reset'])->name('reset');
    Route::put('/ai', [ChatbotController::class, 'updateAi'])->name('ai.update');
    Route::delete('/ai', [ChatbotController::class, 'destroyAi'])->name('ai.destroy');
});
