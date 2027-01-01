<?php

namespace App\Domain\Data;

/**
 * Commission and swap costs for one symbol.
 */
final readonly class CostBreakdownRow
{
    public function __construct(
        public string $label,
        public int $count,
        public string $commission,
        public string $swap,
        public string $totalCost,
        public string|null $costPercentOfGrossProfit,
    ) {}
}
