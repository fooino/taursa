<?php

namespace App\Actions\Trades;

use App\Domain\Data\TradeData;
use App\Domain\Data\TradeExitInput;
use App\Domain\Services\SyncTradeEmotions;
use App\Domain\Services\SyncTradeTags;
use App\Models\Account;
use App\Models\Symbol;
use App\Models\Trade;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Trades\TradeResultService;
use Illuminate\Support\Facades\DB;

final readonly class CreateTradeAction
{
    public function __construct(
        private SyncTradeTags $syncTradeTags,
        private SyncTradeEmotions $syncTradeEmotions,
        private TradeResultService $tradeResult,
        private AccountBalanceService $balanceService,
    ) {}

    /**
     * Log a new trade and its optional first exit atomically.
     */
    public function execute(TradeData $data, TradeExitInput|null $exit = null): Trade
    {
        return DB::transaction(function () use ($data, $exit): Trade {

            $account = Account::query()->findOrFail($data->accountId);

            $symbol = Symbol::query()->findOrFail($data->symbolId);

            $balanceAtEntry = $this->balanceService->balanceAt(account: $account, at: $data->openedAt);

            $trade = Trade::query()->create([
                'account_id'          => $account->id,
                'company_id'          => $account->company_id,
                'symbol_id'           => $symbol->id,
                'import_batch_id'     => $data->importBatchId,
                'direction'           => $data->direction,
                'order_type'          => $data->orderType,
                'status'              => $data->status,
                'opened_at'           => $data->openedAt,
                'closed_at'           => null,
                'lot_size'            => $data->lotSize,
                'entry_price'         => $data->entryPrice,
                'initial_stop_loss'   => $data->initialStopLoss,
                'initial_take_profit' => $data->initialTakeProfit,
                'current_stop_loss'   => $data->initialStopLoss,
                'current_take_profit' => $data->initialTakeProfit,
                'risk_amount'         => null,
                'risk_percent'        => null,
                'planned_rr'          => null,
                'balance_at_entry'    => $balanceAtEntry,
                'gross_pnl'           => null,
                'net_pnl'             => null,
                'pnl_percent'         => null,
                'conversion_rate'     => $data->conversionRate,
                'commission'          => $data->commission,
                'swap'                => $data->swap,
                'r_multiple'          => null,
                'average_exit_price'  => null,
                'exited_lots'         => 0,
                'mae_price'           => $data->maePrice,
                'mfe_price'           => $data->mfePrice,
                'became_risk_free_at' => null,
                'notes'               => $data->notes,
                'source'              => $data->source,
                'external_id'         => $data->externalId,
            ]);

            if ($exit !== null) {

                $trade->exits()->create([
                    'exited_at' => $exit->exitedAt,
                    'price'     => $exit->price,
                    'lot_size'  => $exit->lotSize,
                    'note'      => $exit->note,
                ]);
            }

            $this->syncTradeTags->execute(trade: $trade, tagIds: $data->tagIds);

            $this->syncTradeEmotions->execute(trade: $trade, beforeIds: $data->emotionIdsBefore, afterIds: $data->emotionIdsAfter);

            $trade->update($this->tradeResult->calculate(trade: $trade));

            return $trade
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
