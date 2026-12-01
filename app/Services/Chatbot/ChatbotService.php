<?php

namespace App\Services\Chatbot;

use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\Portfolio;

/**
 * 챗봇 질문 1건 처리: 사용자 메시지 저장 → AI(키가 있을 때) 또는 규칙 기반 응답 → 답변 저장 → 집계
 */
class ChatbotService
{
    /** API 로 보내는 최근 대화 수 (사용자·답변 합계) */
    public const HISTORY_LIMIT = 10;

    public function __construct(
        private readonly ChatbotSettings $settings,
        private readonly RuleResponder $rules,
        private readonly ClaudeClient $claude,
    ) {}

    /**
     * @return array{text: string, links: list<array{label: string, href: string}>, source: string}
     */
    public function answer(ChatbotConversation $conversation, string $question): array
    {
        $this->store($conversation, 'user', $question);

        $config = $this->settings->current();
        $reply = $this->aiReply($conversation, $config, $question);

        if ($reply !== null) {
            $source = 'ai';
            $links = $this->rules->links($this->rules->intent($question), forAi: true);
            $this->settings->incrementMonthlyCount();
        } else {
            $source = 'rule';
            ['text' => $reply, 'links' => $links] = $this->rules->reply($question, $config['tone']);
        }

        $this->store($conversation, 'assistant', $reply, $source);

        return ['text' => $reply, 'links' => $links, 'source' => $source];
    }

    private function aiReply(ChatbotConversation $conversation, array $config, string $question): ?string
    {
        $apiKey = $this->settings->apiKey();
        if ($apiKey === null) {
            return null;
        }

        return $this->claude->reply(
            $apiKey,
            $this->settings->ai()['model'],
            $this->systemPrompt($config),
            $this->history($conversation),
        );
    }

    /** 최근 대화 (사용자 메시지로 시작해야 하므로 앞쪽 답변은 버림) */
    private function history(ChatbotConversation $conversation): array
    {
        $messages = $conversation->messages()->reorder('id', 'desc')->limit(self::HISTORY_LIMIT)->get()->reverse()->values();
        while ($messages->isNotEmpty() && $messages->first()->role !== 'user') {
            $messages->shift();
        }

        return $messages->map(fn (ChatbotMessage $m) => ['role' => $m->role, 'content' => $m->content])->all();
    }

    private function store(ChatbotConversation $conversation, string $role, string $content, ?string $source = null): void
    {
        $conversation->messages()->create(['role' => $role, 'content' => $content, 'source' => $source]);
        $conversation->increment('message_count');
    }

    /** 사이트 정보·말투·견적/포트폴리오 안내를 담은 시스템 프롬프트 */
    private function systemPrompt(array $config): string
    {
        $tone = match ($config['tone']) {
            'calm' => '차분하고 신뢰감 있게, "~안내드리겠습니다." 같은 어미로 답한다. 이모지는 쓰지 않는다.',
            'warm' => '따뜻하게 공감하며, "~같이 살펴볼까요?" 같은 어미로 답한다.',
            'concise' => '간결하고 사실적으로, "~안내드립니다." 같은 어미로 짧게 답한다. 이모지는 쓰지 않는다.',
            default => '밝고 친근하게, "~알려드릴게요" 같은 어미로 답하고 이모지는 가끔 하나만 쓴다.',
        };

        $works = Portfolio::query()->published()->ordered()->limit(6)->pluck('title')->filter()->implode(', ');
        $portfolio = route('portfolio.index', [], false);
        $contact = route('home', [], false).'#contact';

        return <<<PROMPT
        너는 디지털 에이전시 fuse.lab 웹사이트의 상담 챗봇 "{$config['name']}" 이다.

        [회사 정보]
        - 서비스: 웹서비스·MVP, 브랜드 웹사이트, 자동화·내부 도구, UX·UI 디자인, 콘텐츠·커뮤니티, 디지털 경험
        - 작업 사례: 사이트의 포트폴리오 페이지({$portfolio})
        - 대표 작업: {$works}
        - 진행 과정: 기획 → 디자인 → 개발 → 검수 → 오픈. 보통 기획부터 오픈까지 8~12주이며 페이지 수와 기능에 따라 달라짐
        - 견적: 프로젝트 범위·일정에 따라 다르며, 메인 페이지 하단 견적 문의 폼({$contact})으로 접수하면 담당자가 안내
        - 이메일 {$this->rules->email()} / 전화 {$this->rules->phone()} / 주소 {$this->rules->address()}

        [답변 규칙]
        - 한국어로, 3~4문장 이내로 답한다. 마크다운·목록 기호 없이 일반 텍스트로만 쓴다.
        - 말투: {$tone}
        - 위 정보에 없는 가격·일정·경력·고객사 등은 지어내지 말고 견적 문의 폼이나 연락처로 안내한다.
        - fuse.lab 과 관계없는 요청(코드 작성, 일반 상식 등)은 정중히 거절하고 프로젝트 상담으로 안내한다.
        PROMPT;
    }
}
