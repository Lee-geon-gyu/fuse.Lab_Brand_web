<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case ChangesRequested = 'changes_requested';
    case Signed = 'signed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => '확인 요청',
            self::Approved => '승인',
            self::ChangesRequested => '수정 요청',
            self::Signed => '동의 및 서명',
        };
    }
}
