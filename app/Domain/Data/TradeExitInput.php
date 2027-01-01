<?php

namespace App\Domain\Data;

/**
 * A close or partial close supplied when a trade is first logged.
 */
final readonly class TradeExitInput
{
    public function __construct(
        public string $exitedAt,
        public int|float|string $price,
        public int|float|string $lotSize,
        public string|null $note = null,
    ) {}
}
