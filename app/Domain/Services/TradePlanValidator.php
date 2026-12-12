<?php

namespace App\Domain\Services;

use App\Domain\Exceptions\InvalidTradePlanException;
use App\Enums\Direction;

final readonly class TradePlanValidator
{
    /**
     * Enforce the geometry of a trade plan independently of the presentation layer.
     */
    public function validate(
        Direction $direction,
        string $entryPrice,
        string|null $stopLoss,
        string|null $takeProfit,
        string $lotSize,
    ): void {
        if (!greaterThan($entryPrice, 0)) {
            throw InvalidTradePlanException::field(field: 'entry_price', message: 'Entry price must be greater than zero.');
        }

        if (!greaterThan($lotSize, 0)) {
            throw InvalidTradePlanException::field(field: 'lot_size', message: 'Lot size must be greater than zero.');
        }

        if ($stopLoss !== null) {
            if (!greaterThan($stopLoss, 0)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'Stop loss must be greater than zero.');
            }

            if (equal($stopLoss, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'Stop loss must differ from entry price.');
            }

            if ($direction === Direction::Buy && !lessThan($stopLoss, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'For a buy, the stop loss must be below entry.');
            }

            if ($direction === Direction::Sell && !greaterThan($stopLoss, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_stop_loss', message: 'For a sell, the stop loss must be above entry.');
            }
        }

        if ($takeProfit !== null) {
            if (!greaterThan($takeProfit, 0)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'Take profit must be greater than zero.');
            }

            if ($direction === Direction::Buy && !greaterThan($takeProfit, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'For a buy, the take profit must be above entry.');
            }

            if ($direction === Direction::Sell && !lessThan($takeProfit, $entryPrice)) {
                throw InvalidTradePlanException::field(field: 'initial_take_profit', message: 'For a sell, the take profit must be below entry.');
            }
        }
    }
}
