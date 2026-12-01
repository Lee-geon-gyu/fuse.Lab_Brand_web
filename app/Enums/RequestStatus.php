<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Received = 'received';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Received => '접수',
            self::InProgress => '처리 중',
            self::Done => '완료',
        };
    }
}
