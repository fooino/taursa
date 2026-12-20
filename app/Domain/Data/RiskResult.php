<?php

namespace App\Domain\Data;

/**
 * Initial risk expressed per price unit, in account currency and as a percent.
 */
final readonly class RiskResult
{
    public function __construct(
        public int|float|string $riskPerUnit,
        public int|float|string $riskAmount,
        public int|float|string $riskPercent,
    ) {}
}
