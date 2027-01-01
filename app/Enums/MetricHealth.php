<?php

namespace App\Enums;

enum MetricHealth: string
{
    case VeryBad = 'very_bad';
    case Bad = 'bad';
    case Neutral = 'neutral';
    case Good = 'good';
    case Perfect = 'perfect';

    /**
     * Return the human readable label for the metric health.
     */
    public function label(): string
    {
        return match ($this) {
            self::VeryBad => 'Very bad',
            self::Bad     => 'Bad',
            self::Neutral => 'Neutral',
            self::Good    => 'Good',
            self::Perfect => 'Perfect',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::VeryBad => 'negative',
            self::Bad     => 'warning',
            self::Neutral => 'neutral',
            self::Good    => 'brand',
            self::Perfect => 'positive',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::VeryBad => 'text-negative',
            self::Bad     => 'text-warning',
            self::Neutral => 'text-muted',
            self::Good    => 'text-brand',
            self::Perfect => 'text-positive',
        };
    }
}
