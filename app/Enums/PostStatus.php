<?php

namespace App\Enums;

enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Scheduled = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => '임시저장',
            self::Published => '게시',
            self::Scheduled => '예약',
        };
    }
}
