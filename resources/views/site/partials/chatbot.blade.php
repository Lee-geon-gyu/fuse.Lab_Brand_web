{{-- 사용자 사이트 챗봇 위젯 (layouts.site 가 자동 포함) --}}
@php
    $chatbot = app(\App\Services\Chatbot\ChatbotSettings::class);
@endphp
<x-chatbot.widget :settings="$chatbot->present($chatbot->current())" />
