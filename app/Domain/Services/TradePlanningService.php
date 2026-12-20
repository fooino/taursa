<?php

namespace App\Domain\Services;

use App\Domain\Contracts\RiskCalculator;
use App\Domain\Data\RiskInput;
use App\Domain\Data\TradePlanMetrics;

final readonly class TradePlanningService
{
    public function __construct(
        private RiskCalculator $riskCalculator,
        private PlannedRewardRiskCalculator $rewardRiskCalculator,
    ) {}

    /**
     * Derive risk amount, risk percent and planned RR from a plan.
     */
    public function calculate(
        int|float|string $accountBalance,
        int|float|string $contractSize,
        int|float|string $conversionRate,
        int|float|string $lotSize,
        int|float|string $entryPrice,
        int|float|string $initialStopLoss,
        int|float|string|null $initialTakeProfit,
    ): TradePlanMetrics {

        $risk = $this->riskCalculator->calculate(input: new RiskInput(
            accountBalance: $accountBalance,
            contractSize: $contractSize,
            conversionRate: $conversionRate,
            lotSize: $lotSize,
            entryPrice: $entryPrice,
            stopLoss: $initialStopLoss,
        ));

        $plannedRewardRisk = $this->rewardRiskCalculator->calculate(
            entryPrice: $entryPrice,
            initialStopLoss: $initialStopLoss,
            takeProfit: $initialTakeProfit,
        );

        return new TradePlanMetrics(risk: $risk, plannedRewardRisk: $plannedRewardRisk);
    }
}
