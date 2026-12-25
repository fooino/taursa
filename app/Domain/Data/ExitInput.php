<?php

namespace App\Domain\Data;

/**
 * A single full or partial exit from a position.
 */
final readonly class ExitInput
{
    public function __construct(
        public int|float|string $price,
        public int|float|string $lotSize,
    ) {}
}
