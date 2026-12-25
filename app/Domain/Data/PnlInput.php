<?php

namespace App\Domain\Data;

use App\Enums\Direction;

/**
 * A complete set of exits plus trade-level costs for profit calculation.
 */
final readonly class PnlInput
{
    /**
     * @param  list<ExitInput>  $exits
     */
    public function __construct(
        public Direction $direction,
        public int|float|string $entryPrice,
        public int|float|string $contractSize,
        public int|float|string $conversionRate,
        public array $exits,
        public int|float|string $commission,
        public int|float|string $swap,
    ) {}
}
