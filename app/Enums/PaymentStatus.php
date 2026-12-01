<?php

namespace App\Enums;

/** project_payments.status */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => '결제 대기',
            self::Paid => '결제 완료',
        };
    }
}
