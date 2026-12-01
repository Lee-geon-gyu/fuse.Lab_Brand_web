<?php

use App\Support\Slots;
use Illuminate\Support\HtmlString;

if (! function_exists('slot')) {
    /**
     * 관리자가 바꿀 수 있는 화면 문구. 키·기본값·유형은 문자열 리터럴로 적을 것
     *
     * @param  'text'|'multiline'|'html'  $type
     */
    function slot(string $key, string $default = '', string $type = 'text'): HtmlString|string
    {
        return app(Slots::class)->render($key, $default, $type);
    }
}

if (! function_exists('slot_value')) {
    function slot_value(string $key, string $default = ''): string
    {
        return app(Slots::class)->value($key, $default);
    }
}
