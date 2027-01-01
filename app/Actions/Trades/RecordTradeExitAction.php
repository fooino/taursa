<?php

namespace App\Actions\Trades;

use App\Domain\Data\TradeExitInput;
use App\Models\Trade;
use App\Services\Trades\TradeResultService;
use Illuminate\Support\Facades\DB;

final readonly class RecordTradeExitAction
{
    public function __construct(private TradeResultService $tradeResult) {}

    /**
     * Add a full or partial exit to an open position.
     */
    public function execute(Trade $trade, TradeExitInput $input): Trade
    {
        return DB::transaction(function () use ($trade, $input): Trade {

            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            $locked->exits()->create([
                'exited_at' => $input->exitedAt,
                'price'     => $input->price,
                'lot_size'  => $input->lotSize,
                'note'      => $input->note,
            ]);

            $locked->update($this->tradeResult->calculate(trade: $locked));

            return $locked
                ->refresh()
                ->load(relations: [
                    'account',
                    'symbol',
                    'exits',
                    'adjustments',
                    'tags',
                    'attachments'
                ]);
        });
    }
}
