<?php

namespace App\Enums;

enum EconomicEventSource: string
{
    case ForexFactory = 'forexfactory';

    /**
     * Return the human readable label for the source.
     */
    public function label(): string
    {
        return match ($this) {
            self::ForexFactory => 'Forex Factory',
        };
    }
}
