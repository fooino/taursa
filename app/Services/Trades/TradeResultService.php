<?php

namespace App\Services\Trades;

use App\Domain\Contracts\RiskCalculator;
use App\Domain\Data\ExitInput;
use App\Domain\Data\PnlInput;
use App\Domain\Data\RiskInput;
use App\Domain\Data\RiskResult;
use App\Domain\Data\TradeResult;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Exceptions\InvalidTradePlanException;
use App\Domain\Services\PlannedRewardRiskCalculator;
use App\Domain\Services\TradeResultCalculator;
use App\Enums\TradeStatus;
use App\Models\Trade;
use App\Support\Numbers;

final readonly class TradeResultService
{
    public function __construct(
        private RiskCalculator $riskCalculator,
        private PlannedRewardRiskCalculator $rewardRiskCalculator,
        private TradeResultCalculator $resultCalculator,
    ) {}

    /**
     * Calculate the risk, result and lifecycle attributes of a trade.
     *
     * @return array<string, mixed>
     */
    public function calculate(Trade $trade): array
    {
        $trade->loadMissing(relations: ['account', 'symbol', 'exits']);

        $contractSize = $this->contractSize(trade: $trade);
        $risk = $this->risk(trade: $trade, contractSize: $contractSize);

        return $this->attributes(trade: $trade, contractSize: $contractSize, risk: $risk);
    }

    /**
     * Resolve the contract size used to size and price the position.
     */
    private function contractSize(Trade $trade): string
    {
        $contractSize = $trade->symbol?->contractSizeFor(companyId: $trade->company_id);

        if ($contractSize === null) {
            throw InvalidTradePlanException::field(field: 'symbol_id', message: 'The selected symbol has no contract size for the account company.');
        }

        return $contractSize;
    }

    /**
     * Resolve the required initial stop loss of the trade.
     */
    private function stopLoss(Trade $trade): string
    {
        if ($trade->initial_stop_loss === null) {
            throw InvalidTradeException::field(field: 'initial_stop_loss', message: 'The initial stop loss is required.');
        }

        return $trade->initial_stop_loss;
    }

    /**
     * Calculate the initial risk; invalid input must fail the whole recalculation.
     */
    private function risk(Trade $trade, string $contractSize): RiskResult
    {
        return $this->riskCalculator->calculate(input: new RiskInput(
            lotSize: $trade->lot_size,
            entryPrice: $trade->entry_price,
            stopLoss: $this->stopLoss(trade: $trade),
            contractSize: $contractSize,
            conversionRate: $trade->conversion_rate,
            accountBalance: $trade->account->balance,
        ));
    }

    /**
     * Calculate the planned reward-to-risk ratio when a take profit exists.
     */
    private function plannedRewardRisk(Trade $trade): string|null
    {
        return $this->rewardRiskCalculator->calculate(
            entryPrice: $trade->entry_price,
            initialStopLoss: $this->stopLoss(trade: $trade),
            takeProfit: $trade->initial_take_profit,
        );
    }

    /**
     * Build the persisted attributes for the trade from its current state.
     *
     * @return array<string, mixed>
     */
    private function attributes(Trade $trade, string $contractSize, RiskResult $risk): array
    {
        $attributes = [
            'risk_amount'        => $risk->riskAmount,
            'risk_percent'       => $risk->riskPercent,
            'planned_rr'         => $this->plannedRewardRisk(trade: $trade),
            'exited_lots'        => '0',
            'gross_pnl'          => null,
            'net_pnl'            => null,
            'r_multiple'         => null,
            'average_exit_price' => null,
        ];

        $exits = $this->exitInputs(trade: $trade);

        if ($exits === []) {

            if (!$trade->status->isUnfilled()) {
                $attributes['closed_at'] = null;
            }

            return $attributes;
        }

        $result = $this->result(trade: $trade, contractSize: $contractSize, risk: $risk, exits: $exits);

        $this->applyResult(attributes: $attributes, trade: $trade, result: $result);

        return $attributes;
    }

    /**
     * Map persisted exits to calculator input.
     *
     * @return list<ExitInput>
     */
    private function exitInputs(Trade $trade): array
    {
        return $trade->exits
            ->map(static fn($exit): ExitInput => new ExitInput(
                price: $exit->price,
                lotSize: $exit->lot_size,
            ))
            ->values()
            ->all();
    }

    /**
     * Calculate PnL and R multiples from the exits and the current plan.
     *
     * @param  list<ExitInput>  $exits
     */
    private function result(Trade $trade, string $contractSize, RiskResult $risk, array $exits): TradeResult
    {
        return $this->resultCalculator->calculate(
            pnl: new PnlInput(
                direction: $trade->direction,
                entryPrice: $trade->entry_price,
                contractSize: $contractSize,
                conversionRate: $trade->conversion_rate,
                exits: $exits,
                commission: $trade->commission,
                swap: $trade->swap,
            ),
            initialRiskAmount: $risk->riskAmount,
            initialStopLoss: $this->stopLoss(trade: $trade),
            maePrice: $trade->mae_price,
            mfePrice: $trade->mfe_price,
        );
    }

    /**
     * Merge the calculated result and lifecycle state into the trade attributes.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function applyResult(array &$attributes, Trade $trade, TradeResult $result): void
    {
        $attributes['exited_lots'] = $result->pnl->exitedLots;
        $attributes['gross_pnl'] = $result->pnl->grossPnl;
        $attributes['net_pnl'] = $result->pnl->netPnl;
        $attributes['r_multiple'] = $result->rMultiple;
        $attributes['pnl_percent'] = $this->pnlPercent(trade: $trade, netPnl: $result->pnl->netPnl);
        $attributes['average_exit_price'] = $result->pnl->averageExitPrice;

        $this->applyLifecycle(attributes: $attributes, trade: $trade, result: $result);
    }

    /**
     * Express the net result as a percent of the balance at entry.
     */
    private function pnlPercent(Trade $trade, string $netPnl): string|null
    {
        if ($trade->balance_at_entry === null || !greaterThan($trade->balance_at_entry, 0)) {
            return null;
        }

        return Numbers::calculated(divide(
            multiply($netPnl, 100),
            $trade->balance_at_entry,
        ));
    }

    /**
     * Move the trade between open and closed based on the exited lot total.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function applyLifecycle(array &$attributes, Trade $trade, TradeResult $result): void
    {
        $isFullyExited = greaterThanOrEqual($result->pnl->exitedLots, $trade->lot_size);
        $closedAt = $trade->exits->max(static fn($exit): string => $exit->exited_at);

        if ($isFullyExited && !$trade->status->isUnfilled()) {
            $attributes['status'] = TradeStatus::Closed;
            $attributes['closed_at'] = $closedAt;
        } elseif (!$isFullyExited && $trade->status === TradeStatus::Closed) {
            $attributes['status'] = TradeStatus::Open;
            $attributes['closed_at'] = null;
        }
    }
}
