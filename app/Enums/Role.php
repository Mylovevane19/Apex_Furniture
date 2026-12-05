<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case SalesManager = 'sales_manager';
    case Designer = 'designer';
    case Craftsman = 'craftsman';
    case Accountant = 'accountant';
    case Client = 'client';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::SalesManager => 'Sales Manager',
            self::Designer => 'Designer',
            self::Craftsman => 'Craftsman',
            self::Accountant => 'Accountant',
            self::Client => 'Corporate Client',
        };
    }

    /** Short department chip shown on employee profiles. */
    public function department(): string
    {
        return match ($this) {
            self::Admin => 'Operations',
            self::SalesManager => 'Sales',
            self::Designer => 'Designer',
            self::Craftsman => 'Workshop',
            self::Accountant => 'Finance',
            self::Client => 'Client',
        };
    }

    public function chipClasses(): string
    {
        return match ($this) {
            self::Admin => 'bg-primary text-on-primary',
            self::SalesManager => 'bg-surface-variant text-primary',
            self::Designer => 'bg-tertiary-container text-on-tertiary-container',
            self::Craftsman => 'bg-secondary-container text-on-secondary-container',
            self::Accountant => 'bg-warning-container text-on-warning-container',
            self::Client => 'bg-surface-container-high text-on-surface-variant',
        };
    }

    /** @return list<self> */
    public static function staff(): array
    {
        return [self::Admin, self::SalesManager, self::Designer, self::Craftsman, self::Accountant];
    }
}
