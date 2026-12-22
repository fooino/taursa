<?php

namespace App\Actions\Trades;

use App\Domain\Data\TradeData;
use App\Domain\Exceptions\InvalidTradeException;
use App\Domain\Exceptions\InvalidTradePlanException;
use App\Domain\Services\SyncTradeEmotions;
use App\Domain\Services\SyncTradeTags;
use App\Domain\Services\TradePlanValidator;
use App\Enums\TradeStatus;
use App\Models\Trade;
use App\Services\Accounts\AccountBalanceService;
use App\Services\Trades\TradeResultService;
use Illuminate\Support\Facades\DB;

final readonly class UpdateTradeAction
{
    public function __construct(
        private TradePlanValidator $planValidator,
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
        $this->planValidator->validate(
            direction: $data->direction,
            entryPrice: $data->entryPrice,
            stopLoss: $data->initialStopLoss,
            takeProfit: $data->initialTakeProfit,
            lotSize: $data->lotSize,
        );

        if ($data->openedAt === null) {
            throw InvalidTradeException::field(field: 'opened_at', message: 'The opening time is required.');
        }

        return DB::transaction(function () use ($trade, $data): Trade {
            $locked = Trade::query()->lockForUpdate()->findOrFail($trade->id);
            $locked->loadMissing(relations: ['account', 'symbol', 'exits']);
            $account = $locked->account;
            $symbol = $locked->symbol;

            if ($account === null || $symbol === null) {
                return $locked;
            }

            if ($symbol->contractSizeFor(companyId: $account->company_id) === null) {
                throw InvalidTradePlanException::field(field: 'symbol_id', message: 'The selected symbol has no contract size for the account company.');
            }

            $exitedLots = $locked->exits->isEmpty()
                ? '0'
                : sum('0', ...$locked->exits->pluck('lot_size')->all());

            if (greaterThan($exitedLots, $data->lotSize)) {
                throw InvalidTradeException::field(field: 'lot_size', message: 'Lot size can not be smaller than the already exited lots.');
            }

            if ($data->status->isUnfilled() && !isZero($exitedLots)) {
                throw InvalidTradeException::field(field: 'status', message: 'A trade with exits can not be marked unfilled.');
            }

            if ($data->status === TradeStatus::Closed && !equal($exitedLots, $data->lotSize)) {
                throw InvalidTradeException::field(field: 'status', message: 'A closed trade must be fully exited.');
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

            if ($data->status === TradeStatus::Closed && !$locked->isClosed()) {
                throw InvalidTradeException::field(field: 'status', message: 'A closed trade must be fully exited.');
            }

            return $locked->refresh()->load(relations: ['account', 'symbol', 'exits', 'adjustments', 'tags', 'attachments']);
        }, attempts: 3);
    }
}
