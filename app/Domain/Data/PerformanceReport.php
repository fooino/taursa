<?php

namespace App\Domain\Data;

use App\Models\Trade;
use Illuminate\Database\Eloquent\Collection;

/**
 * Complete report payload used by the dashboard and analytics page.
 */
final readonly class PerformanceReport
{
    /**
     * @param  list<EquityPoint>  $equityCurve
     * @param  list<DistributionBucket>  $rDistribution
     * @param  array<string, list<BreakdownRow>>  $breakdowns
     * @param  Collection<int, Trade>  $rows
     */
    public function __construct(
        public PerformanceSummary $summary,
        public array $equityCurve,
        public array $rDistribution,
        public array $breakdowns,
        public ManagementSummary $management,
        public ExitEfficiencyReport $exitEfficiency,
        public ConcentrationReport $concentration,
        public AdvancedMetrics $advanced,
        public MonteCarloReport $monteCarlo,
        public Collection $rows,
    ) {}
}
