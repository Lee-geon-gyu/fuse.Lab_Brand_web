<?php

namespace App\Enums;

/** projects.status */
enum ProjectStatus: string
{
    case Active = 'active';
    case Done = 'done';
    case Paused = 'paused';

    public function label(): string
    {
        return match ($this) {
            self::Active => '진행 중',
            self::Done => '완료',
            self::Paused => '보류',
        };
    }

    /** 관리자 Status 컴포넌트의 tone */
    public function tone(): string
    {
        return match ($this) {
            self::Active => 'accent',
            self::Done => 'muted',
            self::Paused => 'white',
        };
    }
}
