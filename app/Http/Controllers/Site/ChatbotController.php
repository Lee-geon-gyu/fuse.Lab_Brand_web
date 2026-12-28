<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\ChatbotMessageRequest;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Services\Chatbot\ChatbotService;
use App\Services\Chatbot\RuleResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    /** 세션(대화)당 1시간 질문 수 */
    private const SESSION_LIMIT = 30;

    /** 한 IP 가 쿠키를 바꿔 가며 제한을 피하지 못하게 하는 상한 */
    private const IP_LIMIT = 120;

    private const DECAY_SECONDS = 3600;

    /** 위젯을 처음 열 때: 대화를 만들고(이미 있으면 재사용) 지난 메시지를 돌려줌 */
    public function open(Request $request, RuleResponder $rules): JsonResponse
    {
        $conversation = $this->conversation($request);

        // 첫 답변의 질문까지 읽으려고 한 건 더 가져옴
        $rows = $conversation->messages()->reorder('id', 'desc')->limit(21)->get()->reverse()->values();
        $question = null;
        $messages = $rows->map(function (ChatbotMessage $m) use (&$question, $rules) {
            $message = ['role' => $m->role, 'text' => $m->content];

            if ($m->role === 'user') {
                $question = $m->content;
            } elseif ($question !== null) {
                // 바로가기는 저장하지 않으므로 질문에서 다시 계산
                $message['links'] = $rules->links($rules->intent($question), forAi: $m->source === 'ai');
            }

            return $message;
        })->take(-20)->values();

        return response()->json(['messages' => $messages]);
    }

    public function message(ChatbotMessageRequest $request, ChatbotService $chatbot): JsonResponse
    {
        $conversation = $this->conversation($request);
        $sessionKey = 'chatbot:session:'.$conversation->session_key;
        $ipKey = 'chatbot:ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($sessionKey, self::SESSION_LIMIT) || RateLimiter::tooManyAttempts($ipKey, self::IP_LIMIT)) {
            return response()->json([
                'message' => '질문이 너무 많아요. 잠시 후 다시 시도해 주세요.',
            ], 429);
        }
        RateLimiter::hit($sessionKey, self::DECAY_SECONDS);
        RateLimiter::hit($ipKey, self::DECAY_SECONDS);

        return response()->json(['reply' => $chatbot->answer($conversation, $request->validated('message'))]);
    }

    /** 세션의 대화. 없거나 지워졌으면 새로 만들어 session 에 보관 (견적문의 접수 시 converted 표시에 쓰임) */
    private function conversation(Request $request): ChatbotConversation
    {
        $conversation = ChatbotConversation::query()->find($request->session()->get('chatbot_conversation_id'));

        if (! $conversation) {
            $conversation = ChatbotConversation::query()->create([
                'session_key' => (string) Str::uuid(),
                'ip_address' => $request->ip(),
            ]);
            $request->session()->put('chatbot_conversation_id', $conversation->id);
        }

        return $conversation;
    }
}
