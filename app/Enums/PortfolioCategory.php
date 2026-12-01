<?php

namespace App\Enums;

enum PortfolioCategory: string
{
    case Mvp = 'MVP';
    case Branding = 'BRANDING';
    case UiUx = 'UI/UX';
    case Front = 'FRONT';
    case Detail = 'DETAIL';

    public function label(): string
    {
        return match ($this) {
            self::Mvp => 'MVP',
            self::Branding => 'Branding',
            self::UiUx => 'UI/UX',
            self::Front => 'Front',
            self::Detail => 'Detail',
        };
    }
}
