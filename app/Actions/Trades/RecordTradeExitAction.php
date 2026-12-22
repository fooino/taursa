<?php

namespace App\Actions\Trades;

use App\Domain\Data\TradeExitInput;
use App\Domain\Exceptions\InvalidTradeException;
use App\Enums\TradeStatus;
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
        if (!greaterThan($input->price, 0) || !greaterThan($input->lotSize, 0)) {
            throw InvalidTradeException::field(field: 'exit_price', message: 'Exit price and lot must be greater than zero.');
        }

        return DB::transaction(function () use ($trade, $input): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);

            if ($locked->status !== TradeStatus::Open) {
                throw InvalidTradeException::field(field: 'status', message: 'Only an open position can be reduced or closed.');
            }

            if ($locked->opened_at !== null && $input->exitedAt < $locked->opened_at) {
                throw InvalidTradeException::field(field: 'exited_at', message: 'The exit time can not be before the entry time.');
            }

            $remaining = subtract($locked->lot_size, $locked->exited_lots);

            if (!lessThanOrEqual($input->lotSize, $remaining)) {
                throw InvalidTradeException::field(field: 'lot_size', message: 'The exit lot can not exceed the remaining position.');
            }

            $locked->exits()->create([
                'exited_at' => $input->exitedAt,
                'price'     => $input->price,
                'lot_size'  => $input->lotSize,
                'note'      => $input->note,
            ]);

            $locked->update($this->tradeResult->calculate(trade: $locked));

            return $locked->refresh()->load(relations: ['account', 'symbol', 'exits', 'adjustments', 'tags', 'attachments']);
        }, attempts: 3);
    }
}
