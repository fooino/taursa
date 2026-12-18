<?php

namespace App\Enums;

enum OrderType: string
{
    case Market = 'market';
    case Limit = 'limit';
    case Stop = 'stop';
    case StopLimit = 'stop_limit';

    /**
     * Return the human readable label for the order type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Market    => 'Market',
            self::Limit     => 'Limit',
            self::Stop      => 'Stop',
            self::StopLimit => 'Stop limit',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Market    => 'info',
            self::Limit     => 'neutral',
            self::Stop      => 'warning',
            self::StopLimit => 'warning',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Market    => 'text-info',
            self::Limit     => 'text-muted',
            self::Stop      => 'text-warning',
            self::StopLimit => 'text-warning',
        };
    }
}
