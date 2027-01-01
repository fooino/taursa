<?php

namespace App\Domain\Data;

use App\Enums\MetricHealth;

/**
 * One scoring band inside a metric standard.
 */
final readonly class MetricBand
{
    public function __construct(
        public MetricHealth $health,
        public string $range,
        public string|int|float|null $min = null,
        public string|int|float|null $max = null,
        public bool $minInclusive = true,
        public bool $maxInclusive = true,
    ) {}

    /**
     * Determine whether a value falls into this band.
     */
    public function matches(string|int|float $value): bool
    {
        if ($this->min !== null) {
            if ($this->minInclusive ? lessThan($value, $this->min) : lessThanOrEqual($value, $this->min)) {
                return false;
            }
        }

        if ($this->max !== null) {
            if ($this->maxInclusive ? greaterThan($value, $this->max) : greaterThanOrEqual($value, $this->max)) {
                return false;
            }
        }

        return true;
    }
}
