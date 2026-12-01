<?php

namespace App\Enums;

enum ReviewKind: string
{
    case Document = 'document';
    case Design = 'design';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Document => '문서 확인',
            self::Design => '화면 리뷰',
            self::Final => '최종 검수',
        };
    }
}
