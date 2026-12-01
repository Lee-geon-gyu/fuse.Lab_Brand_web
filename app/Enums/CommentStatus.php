<?php

namespace App\Enums;

enum CommentStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => '작성 중',
            self::Sent => '보냄',
            self::Resolved => '반영 완료',
        };
    }
}
