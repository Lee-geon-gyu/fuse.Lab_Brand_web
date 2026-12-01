<?php

namespace App\Enums;

enum StepStatus: string
{
    case Upcoming = 'upcoming';
    case Current = 'current';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => '예정',
            self::Current => '진행 중',
            self::Done => '완료',
        };
    }
}
