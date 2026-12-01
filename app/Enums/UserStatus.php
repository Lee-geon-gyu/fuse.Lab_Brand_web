<?php

namespace App\Enums;

enum UserStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => '승인 대기',
            self::Active => '사용 중',
            self::Suspended => '이용 정지',
        };
    }
}
