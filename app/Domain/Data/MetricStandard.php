<?php

namespace App\Domain\Data;

use App\Enums\MetricHealth;

/**
 * The standard thresholds and labels for a single analytics metric.
 */
final readonly class MetricStandard
{
    /**
     * @param  list<MetricBand>  $bands
     */
    public function __construct(
        public string $label,
        public string $title,
        public string|null $formula,
        public string $target,
        public array $bands,
        public bool $higherIsBetter,
        public string|int|float $scoreCeiling,
    ) {}

    /**
     * Resolve the band that matches the value.
     */
    public function bandFor(string|int|float $value): MetricBand
    {
        foreach ($this->bands as $band) {
            if ($band->matches(value: $value)) {
                return $band;
            }
        }

        return $this->higherIsBetter ? $this->bands[0] : $this->bands[count($this->bands) - 1];
    }

    /**
     * Resolve the health status for the value.
     */
    public function healthFor(string|int|float $value): MetricHealth
    {
        return $this->bandFor(value: $value)->health;
    }

    /**
     * Resolve a 0-100 progress score for the value.
     */
    public function scoreFor(string|int|float $value): int
    {
        $percent = $this->higherIsBetter
            ? multiply(divide($value, $this->scoreCeiling), 100)
            : subtract(100, multiply(divide($value, $this->scoreCeiling), 100));

        if (lessThan($percent, 0)) {
            return 0;
        }

        if (greaterThan($percent, 100)) {
            return 100;
        }

        return (int) round((float) $percent);
    }
}
