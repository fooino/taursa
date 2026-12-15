<?php

namespace App\Domain\Data;

use App\Enums\EconomicEventImpact;
use App\Enums\EconomicEventSource;

/**
 * Provider-neutral economic event.
 */
final readonly class EconomicEventData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public EconomicEventSource $source,
        public string $externalId,
        public string $title,
        public string $currency,
        public string $scheduledAt,
        public EconomicEventImpact $impact = EconomicEventImpact::High,
        public string|null $actual = null,
        public string|null $forecast = null,
        public string|null $previous = null,
        public string|null $unit = null,
        public array $raw = [],
    ) {}
}
