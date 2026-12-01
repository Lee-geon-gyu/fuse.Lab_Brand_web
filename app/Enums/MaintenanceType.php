<?php

namespace App\Enums;

/** 유지보수 요청 유형 (maintenance_requests.types 에 값 배열로 저장) */
enum MaintenanceType: string
{
    case Design = 'design';
    case Bug = 'bug';
    case Content = 'content';
    case Etc = 'etc';

    public function label(): string
    {
        return match ($this) {
            self::Design => '디자인 수정',
            self::Bug => '기능 오류',
            self::Content => '콘텐츠 교체',
            self::Etc => '기타',
        };
    }
}
