<?php

namespace App\Http\Controllers\Site;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreInquiryRequest;
use App\Mail\InquiryReceived;
use App\Models\ChatbotConversation;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class InquiryController extends Controller
{
    /** 메인 견적문의 폼 접수. fetch(Accept: application/json)면 JSON, 일반 제출이면 /#contact 로 redirect */
    public function store(StoreInquiryRequest $request): JsonResponse|RedirectResponse
    {
        $message = '문의가 접수되었습니다. 확인 후 빠르게 연락드리겠습니다.';

        // 봇이 채우는 숨김 칸: 저장하지 않고 성공처럼 응답
        if ($request->filled('website')) {
            return $this->sent($request, $message);
        }

        $inquiry = Inquiry::create([
            ...$request->safe()->only(['name', 'company', 'email', 'phone', 'budget', 'schedule', 'category', 'message']),
            'privacy_agreed' => true,
            'status' => InquiryStatus::Received,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
        ]);

        // 챗봇 대화에서 이어진 문의면 전환으로 표시
        if ($conversationId = $request->session()->get('chatbot_conversation_id')) {
            ChatbotConversation::query()->whereKey($conversationId)->update(['converted' => true]);
        }

        if ($to = config('inquiry.notify_email')) {
            defer(fn () => Mail::to($to)->send(new InquiryReceived($inquiry)));
        }

        return $this->sent($request, $message);
    }

    private function sent(StoreInquiryRequest $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return redirect('/#contact')->with('inquiry_sent', $message);
    }
}
