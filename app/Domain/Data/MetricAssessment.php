<?php

namespace App\Domain\Data;

use App\Enums\MetricHealth;

/**
 * A summary metric evaluated against its standard.
 */
final readonly class MetricAssessment
{
    public function __construct(
        public MetricStandard $standard,
        public string $value,
        public MetricHealth $health,
        public int $score,
        public string|null $hint = null,
    ) {}
}
