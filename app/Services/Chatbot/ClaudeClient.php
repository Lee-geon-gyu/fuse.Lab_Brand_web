<?php

namespace App\Services\Chatbot;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Anthropic Messages API 호출. 실패하면 null (호출한 쪽이 규칙 기반 응답으로 대체) */
class ClaudeClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    /**
     * @param  list<array{role: string, content: string}>  $messages  user 로 시작해 user 로 끝나는 대화
     */
    public function reply(string $apiKey, string $model, string $system, array $messages): ?string
    {
        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->timeout(20)->acceptJson()->post(self::ENDPOINT, [
                'model' => $model,
                'max_tokens' => 600,
                'system' => $system,
                'messages' => $messages,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('챗봇 AI 연결 실패: '.$e->getMessage());

            return null;
        }

        if ($response->failed()) {
            Log::warning('챗봇 AI 응답 실패', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 300)]);

            return null;
        }

        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        return trim($text) === '' ? null : trim($text);
    }
}
