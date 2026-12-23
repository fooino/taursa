<?php

namespace App\Actions\Trades;

use App\Domain\Data\TradeData;
use App\Domain\Services\SyncTradeEmotions;
use App\Domain\Services\SyncTradeTags;
use App\Models\Trade;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Trades\TradeResultService;
use Illuminate\Support\Facades\DB;

final readonly class UpdateTradeAction
{
    public function __construct(
        private SyncTradeTags $syncTradeTags,
        private SyncTradeEmotions $syncTradeEmotions,
        private TradeResultService $tradeResult,
        private AccountBalanceService $balanceService,
    ) {}

    /**
     * Update the plan and review fields of an existing trade.
     */
    public function execute(Trade $trade, TradeData $data): Trade
    {
        return DB::transaction(function () use ($trade, $data): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);
            $locked->loadMissing(relations: ['account']);
            $account = $locked->account;

            if ($account === null) {
                return $locked;
            }

            if ($locked->balance_at_entry === null || $locked->opened_at?->ne($data->openedAt)) {
                $locked->balance_at_entry = $this->balanceService->balanceAt(account: $account, at: $data->openedAt);
            }

            $hasStopAdjustments = $locked->stopLossAdjustments()->exists();
            $hasTakeProfitAdjustments = $locked->takeProfitAdjustments()->exists();

            $locked->update([
                'company_id'          => $account->company_id,
                'direction'           => $data->direction,
                'order_type'          => $data->orderType,
                'status'              => $data->status,
                'opened_at'           => $data->openedAt,
                'entry_price'         => $data->entryPrice,
                'initial_stop_loss'   => $data->initialStopLoss,
                'initial_take_profit' => $data->initialTakeProfit,
                'current_stop_loss'   => $hasStopAdjustments ? $locked->current_stop_loss : $data->initialStopLoss,
                'current_take_profit' => $hasTakeProfitAdjustments ? $locked->current_take_profit : $data->initialTakeProfit,
                'lot_size'            => $data->lotSize,
                'conversion_rate'     => $data->conversionRate,
                'commission'          => $data->commission,
                'swap'                => $data->swap,
                'mae_price'           => $data->maePrice,
                'mfe_price'           => $data->mfePrice,
                'notes'               => $data->notes,
            ]);

            $this->syncTradeTags->execute(trade: $locked, tagIds: $data->tagIds);
            $this->syncTradeEmotions->execute(trade: $locked, beforeIds: $data->emotionIdsBefore, afterIds: $data->emotionIdsAfter);

            $locked->update($this->tradeResult->calculate(trade: $locked));

            return $locked->refresh()->load(relations: ['account', 'symbol', 'exits', 'adjustments', 'tags', 'attachments']);
        }, attempts: 3);
    }
}
