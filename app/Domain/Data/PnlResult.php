<?php

namespace App\Domain\Data;

/**
 * Gross and net profit plus the weighted average exit information.
 */
final readonly class PnlResult
{
    public function __construct(
        public int|float|string $grossPnl,
        public int|float|string $netPnl,
        public int|float|string $exitedLots,
        public int|float|string|null $averageExitPrice,
    ) {}
}
