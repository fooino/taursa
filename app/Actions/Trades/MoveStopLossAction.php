<?php

namespace App\Actions\Trades;

use App\Enums\AdjustmentType;
use App\Enums\Direction;
use App\Models\Trade;
use Illuminate\Support\Facades\DB;

final readonly class MoveStopLossAction
{
    /**
     * Record a stop-loss change and detect the risk-free moment.
     */
    public function execute(Trade $trade, string $occurredAt, string $price, string|null $note = null): Trade
    {
        return DB::transaction(function () use ($trade, $occurredAt, $price, $note): Trade {

            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            $from = $locked->current_stop_loss;

            $locked->adjustments()->create([
                'type'        => AdjustmentType::StopLossMoved,
                'occurred_at' => $occurredAt,
                'from_price'  => $from,
                'to_price'    => $price,
                'note'        => $note,
            ]);

            $attributes = ['current_stop_loss' => $price];

            $isRiskFree = $locked->direction === Direction::Buy ? greaterThanOrEqual($price, $locked->entry_price) : lessThanOrEqual($price, $locked->entry_price);

            if (
                $isRiskFree &&
                $locked->became_risk_free_at === null
            ) {
                $attributes['became_risk_free_at'] = $occurredAt;
            }

            $locked->update($attributes);

            return $locked
                ->refresh()
                ->load(relations: [
                    'adjustments',
                    'exits',
                    'tags',
                    'attachments'
                ]);
        });
    }
}
