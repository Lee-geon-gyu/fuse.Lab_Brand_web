<?php

namespace App\Services\Chatbot;

/**
 * 규칙 기반 응답 (API 키가 없거나 AI 호출이 실패했을 때)
 * 질문의 키워드로 의도를 고르고, 말투별 문장과 바로가기 링크를 돌려준다
 */
class RuleResponder
{
    /** 앞에 있는 규칙이 먼저 적용됨 (예: "전화 문의" → 연락처, "제작 기간 얼마나" → 진행 과정) */
    private const RULES = [
        'contactInfo' => '/연락처|전화|이메일|메일|주소|위치|오시는|찾아가/u',
        'process' => '/진행|과정|프로세스|절차|단계|기간|일정|얼마나 걸|언제/u',
        'quote' => '/견적|문의|가격|비용|금액|얼마|예산/u',
        'portfolio' => '/포트폴리오|작업|사례|레퍼런스|portfolio/iu',
        'services' => '/서비스|mvp|브랜딩|브랜드|디자인|개발|무엇을|뭐 하/iu',
        'greeting' => '/안녕|하이|반가|hello|^hi\b|헬로/iu',
    ];

    /** AI 답변에도 바로가기 링크를 붙일 의도 (그 밖은 AI 가 자유롭게 답함) */
    private const LINKED_INTENTS = ['contactInfo', 'process', 'quote', 'portfolio', 'services'];

    public function intent(string $text): string
    {
        foreach (self::RULES as $intent => $pattern) {
            if (preg_match($pattern, $text)) {
                return $intent;
            }
        }

        return 'fallback';
    }

    /**
     * @return array{text: string, links: list<array{label: string, href: string}>, intent: string}
     */
    public function reply(string $text, string $tone): array
    {
        $intent = $this->intent($text);
        $tone = isset(ChatbotSettings::TONES[$tone]) ? $tone : 'friendly';

        return [
            'text' => $this->replies($intent)[$tone],
            'links' => $this->links($intent),
            'intent' => $intent,
        ];
    }

    /** 의도에 맞는 바로가기 링크. AI 답변에 붙일 때는 $forAi = true */
    public function links(string $intent, bool $forAi = false): array
    {
        if ($forAi && ! in_array($intent, self::LINKED_INTENTS, true)) {
            return [];
        }

        $contact = $this->link('contact');

        return match ($intent) {
            'quote', 'process', 'fallback' => [$contact],
            'portfolio' => [$this->link('portfolio')],
            'services' => [$this->link('portfolio'), $contact],
            'contactInfo' => [$this->link('email'), $this->link('phone'), $contact],
            default => [],
        };
    }

    private function link(string $key): array
    {
        return match ($key) {
            'contact' => ['label' => '견적 문의하기', 'href' => route('home', [], false).'#contact'],
            'portfolio' => ['label' => '포트폴리오 보기', 'href' => route('portfolio.index', [], false)],
            'email' => ['label' => '메일 보내기', 'href' => 'mailto:'.$this->email()],
            'phone' => ['label' => '전화 걸기', 'href' => 'tel:'.preg_replace('/[^0-9+]/', '', $this->phone())],
        };
    }

    public function email(): string
    {
        return slot_value('footer.email', 'hello@fuselab.example');
    }

    public function phone(): string
    {
        return slot_value('footer.phone', '02-0000-2026');
    }

    public function address(): string
    {
        return slot_value('footer.address', '서울특별시 성동구 성수이로 00길 00, 4F');
    }

    /** @return array<string, string> 말투별 문장 (어미는 관리자 화면의 말투 예시를 따름) */
    private function replies(string $intent): array
    {
        $contactLines = "\n· 이메일: {$this->email()}\n· 전화: {$this->phone()}\n· 주소: {$this->address()}";

        return match ($intent) {
            'quote' => [
                'friendly' => '견적은 프로젝트 범위와 일정에 따라 달라져요. 메인의 견적 문의 폼에 내용을 남겨 주시면 담당자가 확인하고 알려드릴게요 😄',
                'calm' => '견적은 프로젝트 범위와 일정에 따라 산정됩니다. 메인의 견적 문의 폼에 내용을 남겨 주시면 담당자가 검토 후 안내드리겠습니다.',
                'warm' => '어떤 프로젝트를 준비하고 계신가요? 견적 문의 폼에 내용을 남겨 주시면 담당자가 함께 볼게요. 폼으로 같이 가 볼까요?',
                'concise' => '견적은 범위·일정에 따라 다릅니다. 견적 문의 폼으로 접수하시면 안내드립니다.',
            ],
            'process' => [
                'friendly' => '기획 → 디자인 → 개발 → 검수 → 오픈 순서로 진행해요. 보통 기획부터 오픈까지 8~12주 정도 걸리는데, 페이지 수와 기능에 따라 달라서 견적 문의를 남겨 주시면 일정을 같이 알려드릴게요 😄',
                'calm' => '프로젝트는 기획, 디자인, 개발, 검수, 오픈 순으로 진행됩니다. 기획부터 오픈까지 보통 8~12주가 소요되며, 범위에 따라 달라지므로 견적 문의를 남겨 주시면 일정을 안내드리겠습니다.',
                'warm' => '기획부터 디자인, 개발, 검수, 오픈까지 함께 걸어가요. 보통 8~12주 정도인데 범위에 따라 달라져서, 견적 문의를 남겨 주시면 일정을 같이 살펴볼까요?',
                'concise' => '진행: 기획 → 디자인 → 개발 → 검수 → 오픈. 기간은 보통 8~12주이며 범위에 따라 다릅니다. 견적 문의 시 일정을 안내드립니다.',
            ],
            'portfolio' => [
                'friendly' => 'fuse.lab이 만든 작업은 포트폴리오 페이지에서 한눈에 보실 수 있어요. 바로 가는 링크 알려드릴게요 😄',
                'calm' => 'fuse.lab의 작업 사례는 포트폴리오 페이지에서 확인하실 수 있습니다. 아래 링크로 안내드리겠습니다.',
                'warm' => '저희가 만든 작업들이 포트폴리오에 모여 있어요. 어떤 프로젝트가 있는지 같이 살펴볼까요?',
                'concise' => '작업 사례는 포트폴리오 페이지에서 안내드립니다.',
            ],
            'services' => [
                'friendly' => 'fuse.lab은 웹서비스·MVP, 브랜드 웹사이트, 자동화·내부 도구, UX·UI 디자인, 콘텐츠·커뮤니티, 디지털 경험을 만들어요. 작업 사례는 포트폴리오에서 알려드릴게요 😄',
                'calm' => 'fuse.lab은 웹서비스·MVP, 브랜드 웹사이트, 자동화·내부 도구, UX·UI 디자인, 콘텐츠·커뮤니티, 디지털 경험 분야를 진행합니다. 포트폴리오에서 자세히 안내드리겠습니다.',
                'warm' => '아이디어를 실제로 작동하는 서비스로 만드는 일을 해요. 웹서비스·MVP부터 브랜드 웹사이트, UX·UI 디자인까지 있어요. 포트폴리오를 같이 살펴볼까요?',
                'concise' => '서비스: 웹서비스·MVP, 브랜드 웹사이트, 자동화·내부 도구, UX·UI 디자인, 콘텐츠·커뮤니티, 디지털 경험. 포트폴리오에서 안내드립니다.',
            ],
            'contactInfo' => [
                'friendly' => "fuse.lab 연락처 알려드릴게요 😄{$contactLines}",
                'calm' => "fuse.lab 연락처를 안내드리겠습니다.{$contactLines}",
                'warm' => "편하신 방법으로 연락 주세요. 연락처를 같이 살펴볼까요?{$contactLines}",
                'concise' => "연락처를 안내드립니다.{$contactLines}",
            ],
            'greeting' => [
                'friendly' => '안녕하세요! 견적, 포트폴리오, 진행 과정, 연락처 중 궁금한 걸 물어보시면 바로 알려드릴게요 😄',
                'calm' => '안녕하세요. 견적, 포트폴리오, 진행 과정, 연락처에 관해 물어보시면 차분히 안내드리겠습니다.',
                'warm' => '반가워요! 견적, 포트폴리오, 진행 과정, 연락처 중에 어떤 게 궁금하신지 같이 살펴볼까요?',
                'concise' => '안녕하세요. 견적·포트폴리오·진행 과정·연락처 문의를 안내드립니다.',
            ],
            default => [
                'friendly' => '그 질문은 제가 아직 답하기 어려워요. 견적, 포트폴리오, 진행 과정, 연락처를 물어보시거나 견적 문의 폼에 남겨 주시면 담당자가 알려드릴게요 😄',
                'calm' => '해당 질문에는 바로 답변드리기 어렵습니다. 견적 문의 폼에 남겨 주시면 담당자가 확인 후 안내드리겠습니다.',
                'warm' => '그 부분은 담당자와 직접 이야기하시는 게 좋겠어요. 견적 문의 폼에 남겨 주시면 함께 고민할게요. 같이 가 볼까요?',
                'concise' => '답변할 수 없는 질문입니다. 견적 문의 폼으로 접수하시면 안내드립니다.',
            ],
        };
    }
}
