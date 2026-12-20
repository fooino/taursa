<?php

namespace App\Enums;

enum EconomicEventImpact: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    /**
     * Return the human readable label for the impact.
     */
    public function label(): string
    {
        return match ($this) {
            self::High   => 'High',
            self::Medium => 'Medium',
            self::Low    => 'Low',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::High   => 'negative',
            self::Medium => 'warning',
            self::Low    => 'neutral',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::High   => 'text-negative',
            self::Medium => 'text-warning',
            self::Low    => 'text-muted',
        };
    }
}
