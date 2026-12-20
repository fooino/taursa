<?php

namespace App\Domain\Data;

/**
 * Everything needed to size the initial risk of a trade.
 */
final readonly class RiskInput
{
    public function __construct(
        public int|float|string $accountBalance,
        public int|float|string $contractSize,
        public int|float|string $conversionRate,
        public int|float|string $lotSize,
        public int|float|string $entryPrice,
        public int|float|string $stopLoss,
    ) {}
}
