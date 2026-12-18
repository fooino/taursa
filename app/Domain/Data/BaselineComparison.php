<?php

namespace App\Domain\Data;

/**
 * Current period versus the immediately preceding baseline period.
 */
final readonly class BaselineComparison
{
    /**
     * @param  list<MetricDelta>  $metrics
     */
    public function __construct(
        public PerformanceSummary $current,
        public PerformanceSummary $baseline,
        public string $currentFrom,
        public string $currentTo,
        public string $baselineFrom,
        public string $baselineTo,
        public int $baselineDays,
        public array $metrics,
        public bool $lowSample,
    ) {}
}
