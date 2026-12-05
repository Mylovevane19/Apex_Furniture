<?php

namespace App\Enums;

enum OrderStage: string
{
    case DesignPending = 'design_pending';
    case DesignApproved = 'design_approved';
    case InProduction = 'in_production';
    case QualityCheck = 'quality_check';
    case ReadyForDelivery = 'ready_for_delivery';
    case Delivered = 'delivered';

    public function label(): string
    {
        return match ($this) {
            self::DesignPending => 'Awaiting Design',
            self::DesignApproved => 'Design Approved',
            self::InProduction => 'In Production',
            self::QualityCheck => 'Quality Check',
            self::ReadyForDelivery => 'Ready for Delivery',
            self::Delivered => 'Delivered',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::DesignPending => 'bg-surface-container-high text-on-surface-variant',
            self::DesignApproved => 'bg-tertiary-container text-on-tertiary-container',
            self::InProduction => 'bg-warning-container text-on-warning-container',
            self::QualityCheck => 'bg-surface-variant text-primary',
            self::ReadyForDelivery => 'bg-success-container text-on-success-container',
            self::Delivered => 'bg-secondary-container text-on-secondary-container',
        };
    }

    /** Position in the 4-stage workshop cadence shown to clients (0 = not started). */
    public function step(): int
    {
        return match ($this) {
            self::DesignPending => 0,
            self::DesignApproved => 1,
            self::InProduction => 2,
            self::QualityCheck => 3,
            self::ReadyForDelivery, self::Delivered => 4,
        };
    }

    public function next(): ?self
    {
        $cases = self::cases();
        $i = array_search($this, $cases, true);

        return $cases[$i + 1] ?? null;
    }

    public function previous(): ?self
    {
        $cases = self::cases();
        $i = array_search($this, $cases, true);

        return $i > 0 ? $cases[$i - 1] : null;
    }

    /** Whether the order still occupies workshop capacity. */
    public function occupiesWorkshop(): bool
    {
        return in_array($this, [self::DesignPending, self::DesignApproved, self::InProduction, self::QualityCheck], true);
    }

    /** The four stages the workshop team moves an order through. */
    public static function workshopStages(): array
    {
        return [self::DesignApproved, self::InProduction, self::QualityCheck, self::ReadyForDelivery];
    }

    /** @return list<string> */
    public static function activeValues(): array
    {
        return array_map(fn (self $s) => $s->value, array_filter(self::cases(), fn (self $s) => $s !== self::Delivered));
    }
}
