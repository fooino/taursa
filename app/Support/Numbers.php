<?php

namespace App\Support;

final class Numbers
{
    public const int AMOUNT_DECIMALS = 12;

    public const int PERCENT_DECIMALS = 5;

    /**
     * Cast string for amount columns and attributes.
     */
    public static function amountCast(): string
    {
        return 'decimal:' . self::AMOUNT_DECIMALS;
    }

    /**
     * Cast string for percent columns and attributes.
     */
    public static function percentCast(): string
    {
        return 'decimal:' . self::PERCENT_DECIMALS;
    }

    /**
     * Validation rule for amount inputs.
     */
    public static function amountRule(): string
    {
        return 'decimal:0,' . self::AMOUNT_DECIMALS;
    }

    /**
     * Validation rule for percent inputs.
     */
    public static function percentRule(): string
    {
        return 'decimal:0,' . self::PERCENT_DECIMALS;
    }

    /**
     * Truncate a derived analytics calculation to the percent precision.
     */
    public static function calculated(string $value): string
    {
        return (string) math(precision: self::PERCENT_DECIMALS)->number($value);
    }
}
