<?php

namespace App\Actions\Trades;

use App\Enums\AdjustmentType;
use App\Models\Trade;
use Illuminate\Support\Facades\DB;

final readonly class MoveTakeProfitAction
{
    /**
     * Record a take-profit change while the position is open.
     */
    public function execute(Trade $trade, string $occurredAt, string $price, string|null $note = null): Trade
    {
        return DB::transaction(function () use ($trade, $occurredAt, $price, $note): Trade {

            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            $locked->adjustments()->create([
                'type'        => AdjustmentType::TakeProfitMoved,
                'occurred_at' => $occurredAt,
                'from_price'  => $locked->current_take_profit,
                'to_price'    => $price,
                'note'        => $note,
            ]);

            $locked->update(['current_take_profit' => $price]);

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
