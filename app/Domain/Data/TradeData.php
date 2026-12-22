<?php

namespace App\Domain\Data;

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;

/**
 * Typed plan for creating or updating a trade.
 */
final readonly class TradeData
{
    /**
     * @param  list<int>  $tagIds
     * @param  list<int>  $emotionIdsBefore
     * @param  list<int>  $emotionIdsAfter
     */
    public function __construct(
        public int $accountId,
        public int $symbolId,
        public Direction $direction,
        public OrderType $orderType,
        public TradeStatus $status,
        public string|null $openedAt,
        public int|float|string $lotSize,
        public int|float|string $entryPrice,
        public int|float|string $initialStopLoss,
        public int|float|string|null $initialTakeProfit,
        public int|float|string $conversionRate,
        public int|float|string $commission,
        public int|float|string $swap,
        public int|float|string|null $maePrice,
        public int|float|string|null $mfePrice,
        public string|null $notes,
        public array $tagIds,
        public array $emotionIdsBefore = [],
        public array $emotionIdsAfter = [],
        public TradeSource $source = TradeSource::Manual,
        public string|null $externalId = null,
        public int|null $importBatchId = null,
    ) {}
}
