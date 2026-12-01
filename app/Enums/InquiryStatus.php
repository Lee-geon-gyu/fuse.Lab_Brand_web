<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case Received = 'received';
    case Reviewing = 'reviewing';
    case Waiting = 'waiting';
    case Done = 'done';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Received => '접수 완료',
            self::Reviewing => '검토 중',
            self::Waiting => '답변 대기',
            self::Done => '처리 완료',
            self::Rejected => '반려',
        };
    }
}
