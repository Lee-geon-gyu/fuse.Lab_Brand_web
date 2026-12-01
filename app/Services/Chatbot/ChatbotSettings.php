<?php

namespace App\Services\Chatbot;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * 챗봇 설정 저장소 (settings 테이블)
 * - chatbot       : 사용자 위젯에 반영되는 저장값 {name, greeting, icon, color, tone, welcome}
 * - chatbot.draft : 관리자 '임시저장' 값. 관리자 화면 미리보기에만 반영
 * - chatbot.ai    : {api_key(암호화), model, monthly_count, month}
 *
 * Setting::get 은 요청 안에서 한 번 읽은 값을 캐시하므로, 저장 직후 다시 읽는 이 클래스는 직접 조회한다
 */
class ChatbotSettings
{
    public const KEY = 'chatbot';

    public const DRAFT_KEY = 'chatbot.draft';

    public const AI_KEY = 'chatbot.ai';

    /** 아이콘 디스크 폴더 (public 디스크) */
    public const ICON_DIR = 'chatbot/icons';

    /** 기본 제공 아이콘 글자 */
    public const ICON_PRESETS = ['f.', 'AI', '?', '!'];

    /** 테마 색상 프리셋 (Figma 시안 순서) */
    public const COLOR_PRESETS = ['#8b5cff', '#ffffff', '#ff5a5a', '#22c55e', '#f5b301'];

    /** 말투: 값 => [표시명, 설명, 예시 어미] */
    public const TONES = [
        'friendly' => ['label' => '친근하게', 'hint' => '밝고 친근한 예시', 'sample' => '~ 알려드릴게요 😄'],
        'calm' => ['label' => '차분하게', 'hint' => '차분하고 신뢰감 예시', 'sample' => '~ 안내드리겠습니다.'],
        'warm' => ['label' => '따듯하게', 'hint' => '밝고 친근한 예시', 'sample' => '~ 같이 살펴볼까요?'],
        'concise' => ['label' => '간결하게', 'hint' => '간결하고 사실적 예시', 'sample' => '~ 안내드립니다.'],
    ];

    /** 선택할 수 있는 Claude 모델 */
    public const MODELS = ['claude-sonnet-5-5', 'claude-haiku-4-5', 'claude-sonnet-4-5', 'claude-opus-4-5'];

    public const DEFAULT_MODEL = 'claude-sonnet-5-5';

    /** @return array{name: string, greeting: string, icon: string, color: string, tone: string, welcome: string} */
    public function defaults(): array
    {
        return [
            'name' => 'fuse bot',
            'greeting' => '무엇이든 물어보세요',
            'icon' => 'f.',
            'color' => '#8b5cff',
            'tone' => 'friendly',
            'welcome' => "안녕하세요! fuse.lab 챗봇이에요 😄\n견적, 진행 과정, 포트폴리오가 궁금하면 편하게 물어보세요.",
        ];
    }

    /** 사용자 위젯에 쓰는 저장값 (없는 칸은 기본값) */
    public function current(): array
    {
        return $this->normalize($this->read(self::KEY));
    }

    /** 임시저장 값. 없으면 null */
    public function draft(): ?array
    {
        $draft = $this->read(self::DRAFT_KEY);

        return $draft === [] ? null : $this->normalize($draft);
    }

    /** 관리자 화면에 채울 값 (임시저장이 있으면 그것) */
    public function formState(): array
    {
        return $this->draft() ?? $this->current();
    }

    public function save(array $values): void
    {
        Setting::put(self::KEY, $this->normalize($values));
        Setting::query()->whereKey(self::DRAFT_KEY)->delete();
        $this->pruneIcons();
    }

    public function saveDraft(array $values): void
    {
        Setting::put(self::DRAFT_KEY, $this->normalize($values));
        $this->pruneIcons();
    }

    /** 저장값·임시저장 모두 지우고 기본값으로 */
    public function reset(): void
    {
        Setting::query()->whereKey([self::KEY, self::DRAFT_KEY])->delete();
        $this->pruneIcons();
    }

    /**
     * 저장값을 화면용으로: 글자 아이콘이면 iconLabel, 업로드면 iconUrl
     *
     * @return array<string, mixed>
     */
    public function present(array $values): array
    {
        $isCustom = ! in_array($values['icon'], self::ICON_PRESETS, true);

        return $values + [
            'iconLabel' => $isCustom ? '' : $values['icon'],
            'iconUrl' => $isCustom ? Storage::disk('public')->url($values['icon']) : '',
            'on' => $this->contrastColor($values['color']),
            'fg' => $this->readableColor($values['color']),
        ];
    }

    /** 테마 색 위에 올릴 글자색 (밝은 색이면 검정, 어두운 색이면 흰색) */
    public function contrastColor(string $hex): string
    {
        return $this->luminance($hex) > 0.62 ? '#111111' : '#ffffff';
    }

    /** 흰 배경 위에서 읽히는 글자·테두리색 (너무 밝은 테마색은 검정으로) */
    public function readableColor(string $hex): string
    {
        return $this->luminance($hex) > 0.62 ? '#111111' : $hex;
    }

    // ---- AI 연동 ----

    /** @return array{api_key: ?string, model: string, monthly_count: int, month: ?string} */
    public function ai(): array
    {
        $ai = $this->read(self::AI_KEY);

        return [
            'api_key' => $ai['api_key'] ?? null,
            'model' => in_array($ai['model'] ?? null, self::MODELS, true) ? $ai['model'] : self::DEFAULT_MODEL,
            'monthly_count' => (int) ($ai['monthly_count'] ?? 0),
            'month' => $ai['month'] ?? null,
        ];
    }

    /** 복호화한 API 키. 없거나 복호화 실패면 null */
    public function apiKey(): ?string
    {
        $encrypted = $this->ai()['api_key'];
        if (! $encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted) ?: null;
        } catch (DecryptException) {
            return null;
        }
    }

    /** 관리자 화면용 마스킹 키 (원문은 화면으로 보내지 않음). 키가 없으면 null */
    public function maskedKey(): ?string
    {
        $key = $this->apiKey();
        if ($key === null) {
            return null;
        }

        $prefix = str_starts_with($key, 'sk-ant-') ? 'sk-ant-' : '';

        return $prefix.str_repeat('•', 16).substr($key, -4);
    }

    /** 이번 달 AI 응답 수 */
    public function monthlyCount(): int
    {
        $ai = $this->ai();

        return $ai['month'] === now()->format('Y-m') ? $ai['monthly_count'] : 0;
    }

    /** 키·모델 저장. $apiKey 가 null 이면 기존 키 유지 */
    public function saveAi(?string $apiKey, string $model): void
    {
        $ai = $this->read(self::AI_KEY);
        $ai['model'] = $model;
        if ($apiKey !== null && $apiKey !== '') {
            $ai['api_key'] = Crypt::encryptString($apiKey);
        }
        Setting::put(self::AI_KEY, $ai + ['api_key' => null]);
    }

    public function deleteApiKey(): void
    {
        $ai = $this->read(self::AI_KEY);
        $ai['api_key'] = null;
        Setting::put(self::AI_KEY, $ai);
    }

    /** AI 응답 1건 집계 (달이 바뀌면 0부터) */
    public function incrementMonthlyCount(): void
    {
        DB::transaction(function (): void {
            $row = Setting::query()->lockForUpdate()->find(self::AI_KEY);
            $ai = $row?->value ?? [];
            $month = now()->format('Y-m');
            $count = ($ai['month'] ?? null) === $month ? (int) ($ai['monthly_count'] ?? 0) : 0;

            Setting::put(self::AI_KEY, array_merge($ai, ['monthly_count' => $count + 1, 'month' => $month]));
        });
    }

    // ---- 내부 ----

    /** @return array<string, mixed> */
    private function read(string $key): array
    {
        return Setting::query()->find($key)?->value ?? [];
    }

    private function normalize(array $values): array
    {
        $defaults = $this->defaults();
        $merged = array_replace($defaults, array_intersect_key($values, $defaults));

        if (! preg_match('/^#[0-9a-f]{6}$/', strtolower((string) $merged['color']))) {
            $merged['color'] = $defaults['color'];
        }
        $merged['color'] = strtolower($merged['color']);
        if (! isset(self::TONES[$merged['tone']])) {
            $merged['tone'] = $defaults['tone'];
        }

        return array_map('strval', $merged);
    }

    private function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map('hexdec', str_split(ltrim($hex, '#'), 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
    }

    /** 저장값·임시저장 어디에서도 쓰지 않는 업로드 아이콘 파일 삭제 */
    private function pruneIcons(): void
    {
        $used = array_filter([$this->read(self::KEY)['icon'] ?? null, $this->read(self::DRAFT_KEY)['icon'] ?? null]);
        $disk = Storage::disk('public');

        foreach ($disk->files(self::ICON_DIR) as $file) {
            if (! in_array($file, $used, true)) {
                $disk->delete($file);
            }
        }
    }
}
