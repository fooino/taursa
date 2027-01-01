<?php

namespace App\Queries\Trades;

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeStatus;
use App\Models\Trade;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class TradeIndexQuery
{
    /**
     * @return LengthAwarePaginator<int, Trade>
     */
    public function paginate(
        int|null $accountId = null,
        int|string|null $symbolId = null,
        TradeStatus|string|null $status = null,
        Direction|string|null $direction = null,
        OrderType|string|null $orderType = null,
        int|float|string|null $search = null,
        string|null $fromUtc = null,
        string|null $toUtc = null,
        int $perPage = 20,
        string $sortBy = 'opened_at',
        string $sortDir = 'desc',
    ): LengthAwarePaginator {

        return Trade::query()
            ->with(relations: ['account', 'symbol', 'tags'])
            ->withCount('attachments')
            ->forAccount($accountId)
            ->forSymbol($symbolId)
            ->withStatus($status)
            ->withDirection($direction)
            ->withOrderType($orderType)
            ->search($search)
            ->openedBetween($fromUtc, $toUtc)
            ->orderBy($sortBy, $sortDir)
            ->paginate(perPage: $perPage);
    }
}
