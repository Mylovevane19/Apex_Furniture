<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Ach = 'ach';
    case Wire = 'wire';
    case Check = 'check';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Ach => 'Corporate ACH Transfer',
            self::Wire => 'Wire Transfer',
            self::Check => 'Company Check',
            self::Card => 'Corporate Card',
        };
    }
}
