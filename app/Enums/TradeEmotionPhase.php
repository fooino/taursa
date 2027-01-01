<?php

namespace App\Enums;

enum TradeEmotionPhase: string
{
    case Before = 'before';
    case After = 'after';

    /**
     * Return the human readable label for the phase.
     */
    public function label(): string
    {
        return match ($this) {
            self::Before => 'Before entry',
            self::After  => 'After close',
        };
    }
}
