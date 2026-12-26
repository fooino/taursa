<?php

namespace App\Domain\Data;

/**
 * One normalized event in the life of a trade.
 */
final readonly class TimelineEvent
{
    public function __construct(
        public string $type,
        public string $title,
        public string $occurredAt,
        public string|null $detail = null,
        public int|float|string|null $price = null,
        public int|float|string|null $lots = null,
        public string|null $note = null,
        public bool $marker = false,
    ) {}
}
