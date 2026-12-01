<?php

use App\Http\Controllers\Site\ChatbotController;
use Illuminate\Support\Facades\Route;

// 챗봇 위젯 API (JSON). 대화는 session 의 chatbot_conversation_id 로 이어짐
Route::post('/chatbot/open', [ChatbotController::class, 'open'])->name('chatbot.open');
Route::post('/chatbot/messages', [ChatbotController::class, 'message'])->name('chatbot.messages');
