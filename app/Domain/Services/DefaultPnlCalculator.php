<?php

namespace App\Domain\Services;

use App\Domain\Contracts\PnlCalculator;
use App\Domain\Data\PnlInput;
use App\Domain\Data\PnlResult;
use App\Domain\Exceptions\InvalidPnlException;
use App\Enums\Direction;

final readonly class DefaultPnlCalculator implements PnlCalculator
{
    /**
     * Calculate profit from every exit, then subtract commission and apply signed swap.
     */
    public function calculate(PnlInput $input): PnlResult
    {
        $this->validate(input: $input);

        if ($input->exits === []) {

            return new PnlResult(
                grossPnl: '0',
                netPnl: '0',
                exitedLots: '0',
                averageExitPrice: null,
            );
        }

        $grossPnl = '0';
        $exitedLots = '0';
        $weightedExitValue = '0';

        foreach ($input->exits as $exit) {
            
            $priceMove = subtract($exit->price, $input->entryPrice);

            if ($input->direction === Direction::Sell) {
                $priceMove = multiply($priceMove, '-1');
            }

            $grossPnl = sum(
                $grossPnl,
                multiply($priceMove, $input->contractSize, $input->conversionRate, $exit->lotSize),
            );

            $exitedLots = sum($exitedLots, $exit->lotSize);
            $weightedExitValue = sum($weightedExitValue, multiply($exit->price, $exit->lotSize));
        }

        $averageExitPrice = divide($weightedExitValue, $exitedLots);
        $netPnl = sum(subtract($grossPnl, $input->commission), $input->swap);

        return new PnlResult(
            grossPnl: $grossPnl,
            netPnl: $netPnl,
            exitedLots: $exitedLots,
            averageExitPrice: $averageExitPrice,
        );
    }

    /**
     * Ensure every profit input is usable before calculating totals.
     */
    private function validate(PnlInput $input): void
    {
        if (lessThanOrEqual($input->entryPrice, 0)) {

            throw InvalidPnlException::field(field: 'entry_price', reason: 'The entry price must be greater than zero.');
        }

        if (lessThanOrEqual($input->contractSize, 0)) {

            throw InvalidPnlException::field(field: 'contract_size', reason: 'The contract size must be greater than zero.');
        }

        if (lessThanOrEqual($input->conversionRate, 0)) {

            throw InvalidPnlException::field(field: 'conversion_rate', reason: 'The conversion rate must be greater than zero.');
        }

        if (lessThan($input->commission, 0)) {

            throw InvalidPnlException::field(field: 'commission', reason: 'Commission is a cost and may not be negative.');
        }

        foreach ($input->exits as $exit) {

            if (lessThanOrEqual($exit->price, 0)) {

                throw InvalidPnlException::field(field: 'exit_price', reason: 'Every exit price must be greater than zero.');
            }

            if (lessThanOrEqual($exit->lotSize, 0)) {

                throw InvalidPnlException::field(field: 'exit_lot_size', reason: 'Every exit lot size must be greater than zero.');
            }
        }
    }
}
