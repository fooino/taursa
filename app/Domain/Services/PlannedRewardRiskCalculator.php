<?php

namespace App\Domain\Services;

use App\Domain\Exceptions\InvalidRiskException;
use App\Support\Numbers;

final readonly class PlannedRewardRiskCalculator
{
    /**
     * Compare the planned target distance with the initial stop distance.
     */
    public function calculate(int|float|string $entryPrice, int|float|string $initialStopLoss, int|float|string|null $takeProfit): string|null
    {
        if ($takeProfit === null) {
            return null;
        }

        $risk = subtract($entryPrice, $initialStopLoss);

        if (lessThan($risk, 0)) {
            $risk = multiply($risk, '-1');
        }

        if (isZero($risk)) {
            throw InvalidRiskException::field(field: 'initial_stop_loss', reason: 'The initial stop loss must differ from the entry price.');
        }

        $reward = subtract($takeProfit, $entryPrice);

        if (lessThan($reward, 0)) {
            $reward = multiply($reward, '-1');
        }

        return Numbers::calculated(divide($reward, $risk));
    }
}
