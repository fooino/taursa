<?php

namespace App\Domain\Services;

use App\Support\Numbers;

final readonly class RMultipleCalculator
{
    /**
     * Divide the net result by the initial risk amount.
     */
    public function calculate(int|float|string $netPnl, int|float|string $riskAmount): int|float|string|null
    {
        if (isZero(value: $riskAmount)) {
            return null;
        }

        return Numbers::calculated(value: divide($netPnl, $riskAmount));
    }
}
