<?php

namespace App\Enums;

enum TradeStatus: string
{
    case Planned = 'planned';
    case Open = 'open';
    case Closed = 'closed';
    case Cancelled = 'cancelled';
    case NotFilled = 'not_filled';

    /**
     * Return the human readable label for the trade status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Planned   => 'Planned',
            self::Open      => 'Open',
            self::Closed    => 'Closed',
            self::Cancelled => 'Cancelled',
            self::NotFilled => 'Not filled',
        };
    }

    /**
     * Determine whether the trade is currently live.
     */
    public function isOpen(): bool
    {
        return $this === self::Open;
    }

    /**
     * Determine whether the trade has a final result.
     */
    public function isClosed(): bool
    {
        return $this === self::Closed;
    }

    /**
     * Determine whether the trade never produced a position.
     */
    public function isUnfilled(): bool
    {
        return $this === self::Planned
            || $this === self::Cancelled
            || $this === self::NotFilled;
    }

    /**
     * Determine whether no further execution changes are expected.
     */
    public function isTerminal(): bool
    {
        return $this === self::Closed
            || $this === self::Cancelled
            || $this === self::NotFilled;
    }

    public function badge(): string
    {
        return match ($this) {
            self::Planned   => 'info',
            self::Open      => 'brand',
            self::Closed    => 'neutral',
            self::Cancelled => 'negative',
            self::NotFilled => 'warning',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned   => 'text-info',
            self::Open      => 'text-brand',
            self::Closed    => 'text-muted',
            self::Cancelled => 'text-negative',
            self::NotFilled => 'text-warning',
        };
    }
}
