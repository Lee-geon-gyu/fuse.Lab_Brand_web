<?php

namespace App\Enums;

/** 최종 검수 미리보기 기기와 오류 신고의 기기 구분 (issue_reports.device) */
enum DeviceType: string
{
    case Pc = 'pc';
    case Tablet = 'tablet';
    case Mobile = 'mobile';

    public function label(): string
    {
        return match ($this) {
            self::Pc => 'PC',
            self::Tablet => '태블릿',
            self::Mobile => '모바일',
        };
    }

    /** 최종 검수 상단 전환 탭의 글자 */
    public function tabLabel(): string
    {
        return match ($this) {
            self::Pc => 'PC',
            self::Tablet => 'Tablet',
            self::Mobile => 'Mobile',
        };
    }

    /** 미리보기 프레임 폭(px) */
    public function frameWidth(): int
    {
        return match ($this) {
            self::Pc => 1200,
            self::Tablet => 768,
            self::Mobile => 390,
        };
    }
}
