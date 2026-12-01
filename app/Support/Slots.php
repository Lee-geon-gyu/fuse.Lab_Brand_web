<?php

namespace App\Support;

use App\Models\PageSlot;
use Illuminate\Support\HtmlString;

/**
 * 관리자가 바꿀 수 있는 화면 문구 (관리자 > 서브페이지 편집 > 문구 탭)
 *
 * Blade 에서 slot('키', '기본 문구', '유형') 으로 씀. 키·기본값·유형은 문자열 리터럴이어야 함
 * (관리자 화면이 Blade 소스를 읽어 칸을 만들기 때문, App\Services\Pages\SlotScanner 참고)
 * - text: 한 줄 글자 (이스케이프)
 * - multiline: 여러 줄 글자 (이스케이프 후 줄바꿈 → <br>)
 * - html: 관리자가 적은 HTML 그대로
 */
class Slots
{
    /** @var array<string, string|null>|null */
    private ?array $saved = null;

    public function render(string $key, string $default = '', string $type = 'text'): HtmlString|string
    {
        $value = $this->value($key, $default);

        return match ($type) {
            'html' => new HtmlString($value),
            'multiline' => new HtmlString(nl2br(e($value), false)),
            default => $value,
        };
    }

    /** 가공 전 값 (저장값이 없으면 기본값) */
    public function value(string $key, string $default = ''): string
    {
        $this->saved ??= PageSlot::query()->whereNotNull('value')->pluck('value', 'key')->all();

        return $this->saved[$key] ?? $default;
    }

    public function flush(): void
    {
        $this->saved = null;
    }
}
