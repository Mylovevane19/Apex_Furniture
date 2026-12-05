<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Deposit = 'deposit';
    case Progress = 'progress';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Production Deposit',
            self::Progress => 'Progress Billing',
            self::Final => 'Final Balance',
        };
    }
}
