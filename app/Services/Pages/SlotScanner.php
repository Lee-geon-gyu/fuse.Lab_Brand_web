<?php

namespace App\Services\Pages;

/**
 * Blade 소스에서 slot('키', '기본값', '유형') / slot_value('키', '기본값') 호출을 읽어 문구 목록을 만든다.
 *
 * - 인자가 모두 문자열 리터럴인 호출만 읽음 (변수·연결(.)·보간("$x") 이 섞이면 무시)
 * - 작은따옴표는 \\ 와 \' 만, 큰따옴표는 PHP 이스케이프(\n \t \" \$ \x41 \u{…} 등)를 풀어 읽음
 * - ->slot() · ::slot() · $slot() · function slot() · @slot 은 호출로 보지 않음. {{-- 주석 --}} 안은 건너뜀
 * - 같은 키가 여러 번 나오면 처음 호출의 기본값을 쓰고, slot() 호출의 유형이 slot_value() 보다 우선
 */
final class SlotScanner
{
    /** 유형 => [화면 이름, 최대 글자 수] */
    public const TYPES = [
        'text' => ['한 줄', 500],
        'multiline' => ['여러 줄', 5000],
        'html' => ['HTML', 20000],
    ];

    public const KEY_PATTERN = '/^[a-z0-9_.-]{1,100}$/';

    /**
     * @return array<string, array{default: string, type: string}> 키 => 기본값·유형 (소스에 나온 순서)
     */
    public function scan(string $source): array
    {
        if (! str_contains($source, 'slot')) {
            return [];
        }

        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $source) ?? $source;
        $found = [];
        $viaSlot = [];

        preg_match_all('/(?<![\w$>:@])(slot_value|slot)\s*\(/', $source, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[1] as $index => [$name, $offset]) {
            $before = substr($source, max(0, $offset - 40), min(40, $offset));
            if (preg_match('/function\s+&?\s*$/', $before)) {
                continue;
            }

            $callEnd = $matches[0][$index][1] + strlen($matches[0][$index][0]);
            $args = $this->literalArguments($source, $callEnd);
            $isSlot = $name === 'slot';

            if ($args === null || $args === [] || count($args) > ($isSlot ? 3 : 2)) {
                continue;
            }

            $key = $args[0];
            if (! preg_match(self::KEY_PATTERN, $key)) {
                continue;
            }

            $default = $args[1] ?? '';
            $type = $isSlot ? ($args[2] ?? 'text') : 'text';
            $type = isset(self::TYPES[$type]) ? $type : 'text';

            if (! isset($found[$key])) {
                $found[$key] = ['default' => $default, 'type' => $type];
                $viaSlot[$key] = $isSlot;
            } elseif ($isSlot && ! $viaSlot[$key]) {
                $found[$key]['type'] = $type;
                $viaSlot[$key] = true;
            }
        }

        return $found;
    }

    /** 키에서 페이지 키(첫 점 앞부분)를 뽑음: portfolio.hero.title → portfolio */
    public static function prefix(string $key): string
    {
        return strstr($key, '.', true) ?: $key;
    }

    /**
     * '(' 다음부터 ')' 까지 인자를 문자열 리터럴로만 읽음. 리터럴이 아닌 인자가 있으면 null
     *
     * @return list<string>|null
     */
    private function literalArguments(string $source, int $pos): ?array
    {
        $length = strlen($source);
        $args = [];

        while (true) {
            $pos = $this->skipWhitespace($source, $pos);
            if ($pos >= $length) {
                return null;
            }

            if ($source[$pos] === ')') {
                return $args;
            }

            if ($source[$pos] !== "'" && $source[$pos] !== '"') {
                return null;
            }

            $read = $source[$pos] === "'" ? $this->readSingleQuoted($source, $pos) : $this->readDoubleQuoted($source, $pos);
            if ($read === null) {
                return null;
            }

            [$value, $pos] = $read;
            $args[] = $value;

            $pos = $this->skipWhitespace($source, $pos);
            if ($pos >= $length) {
                return null;
            }

            if ($source[$pos] === ',') {
                $pos++;
            } elseif ($source[$pos] !== ')') {
                return null; // 연결(.) 이나 연산자 등
            }
        }
    }

    private function skipWhitespace(string $source, int $pos): int
    {
        return $pos + strspn($source, " \t\r\n", $pos);
    }

    /** @return array{0: string, 1: int}|null [값, 닫는 따옴표 다음 위치] */
    private function readSingleQuoted(string $source, int $pos): ?array
    {
        $length = strlen($source);
        $value = '';

        for ($i = $pos + 1; $i < $length; $i++) {
            $char = $source[$i];

            if ($char === '\\' && isset($source[$i + 1]) && ($source[$i + 1] === '\\' || $source[$i + 1] === "'")) {
                $value .= $source[++$i];
            } elseif ($char === "'") {
                return [$value, $i + 1];
            } else {
                $value .= $char;
            }
        }

        return null;
    }

    /** @return array{0: string, 1: int}|null 변수 보간이 있으면 null */
    private function readDoubleQuoted(string $source, int $pos): ?array
    {
        $length = strlen($source);
        $value = '';

        for ($i = $pos + 1; $i < $length; $i++) {
            $char = $source[$i];

            if ($char === '"') {
                return [$value, $i + 1];
            }

            if ($char === '$' && isset($source[$i + 1]) && preg_match('/[A-Za-z_{]/', $source[$i + 1])) {
                return null;
            }

            if ($char === '{' && ($source[$i + 1] ?? '') === '$') {
                return null;
            }

            if ($char !== '\\' || ! isset($source[$i + 1])) {
                $value .= $char;

                continue;
            }

            $next = $source[++$i];
            $simple = ['n' => "\n", 'r' => "\r", 't' => "\t", 'v' => "\v", 'e' => "\e", 'f' => "\f", '\\' => '\\', '$' => '$', '"' => '"'];

            if (isset($simple[$next])) {
                $value .= $simple[$next];
            } elseif (preg_match('/\G[0-7]{1,3}/', $source, $octal, 0, $i)) {
                $value .= chr(octdec($octal[0]) & 0xFF);
                $i += strlen($octal[0]) - 1;
            } elseif ($next === 'x' && preg_match('/\Gx([0-9A-Fa-f]{1,2})/', $source, $hex, 0, $i)) {
                $value .= chr(hexdec($hex[1]));
                $i += strlen($hex[0]) - 1;
            } elseif ($next === 'u' && preg_match('/\Gu\{([0-9A-Fa-f]+)\}/', $source, $unicode, 0, $i)) {
                $value .= mb_chr(hexdec($unicode[1]), 'UTF-8');
                $i += strlen($unicode[0]) - 1;
            } else {
                $value .= '\\'.$next;
            }
        }

        return null;
    }
}
