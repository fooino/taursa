<?php

namespace App\Domain\Data;

/**
 * Commission and swap costs across the filtered trades.
 */
final readonly class CostReport
{
    /**
     * @param  list<CostBreakdownRow>  $rows
     */
    public function __construct(
        public string $totalCommission,
        public string $totalSwap,
        public string $swapPaid,
        public string $swapCredit,
        public string $totalCost,
        public string|null $costPercentOfGrossProfit,
        public string|null $commissionPercentOfGrossProfit,
        public string|null $swapPercentOfGrossProfit,
        public string|null $commissionSharePercent,
        public string|null $swapSharePercent,
        public string|null $avgCostPerTrade,
        public int $tradesWithCosts,
        public int $totalTrades,
        public array $rows,
    ) {}
}
