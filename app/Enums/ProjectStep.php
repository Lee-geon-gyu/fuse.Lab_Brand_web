<?php

namespace App\Enums;

/**
 * 고객 프로젝트 7단계. 단계 번호가 값이며 project_steps.step_no, projects.current_step 에 저장됨
 */
enum ProjectStep: int
{
    case Contract = 1;
    case Planning = 2;
    case Wireframe = 3;
    case Design = 4;
    case Development = 5;
    case Launch = 6;
    case Maintenance = 7;

    public function label(): string
    {
        return match ($this) {
            self::Contract => '상담 및 견적 · 계약',
            self::Planning => '기획서 · 기능명세',
            self::Wireframe => '와이어프레임',
            self::Design => '디자인 시안',
            self::Development => '개발',
            self::Launch => '검수 및 오픈',
            self::Maintenance => '유지보수',
        };
    }

    /** 고객 확인이 필요한 단계의 확인 방식 (없으면 null) */
    public function reviewKind(): ?ReviewKind
    {
        return match ($this) {
            self::Contract, self::Planning => ReviewKind::Document,
            self::Wireframe, self::Design => ReviewKind::Design,
            self::Launch => ReviewKind::Final,
            default => null,
        };
    }
}
