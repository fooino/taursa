<?php

namespace App\Enums;

enum SymbolType: string
{
    case Forex = 'forex';
    case Metal = 'metal';
    case Crypto = 'crypto';
    case Index = 'index';
    case Commodity = 'commodity';
    case Stock = 'stock';
    case Other = 'other';

    /**
     * Return the human readable label for the symbol type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Forex     => 'Forex',
            self::Metal     => 'Metal',
            self::Crypto    => 'Crypto',
            self::Index     => 'Index',
            self::Commodity => 'Commodity',
            self::Stock     => 'Stock',
            self::Other     => 'Other',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Forex     => 'info',
            self::Metal     => 'warning',
            self::Crypto    => 'brand',
            self::Index     => 'neutral',
            self::Commodity => 'warning',
            self::Stock     => 'info',
            self::Other     => 'muted',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Forex     => 'text-info',
            self::Metal     => 'text-warning',
            self::Crypto    => 'text-brand',
            self::Index     => 'text-muted',
            self::Commodity => 'text-warning',
            self::Stock     => 'text-info',
            self::Other     => 'text-muted',
        };
    }
}
