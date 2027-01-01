<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Advanced extends Component
{
    use Concerns\HasReportFilter;

    /**
     * Render the advanced tab.
     */
    public function render(): View
    {
        $analytics = app(AnalyticsService::class);
        $trades = $analytics->trades(filter: $this->filter());

        if ($trades->isEmpty()) {
            return view(view: 'livewire.analytics.empty-state');
        }

        $monteCarlo = $analytics->monteCarlo(trades: $trades);

        return view(view: 'livewire.analytics.advanced', data: [
            'advanced'        => $analytics->advancedMetrics(trades: $trades),
            'mc'              => $monteCarlo,
            'monteCarloChart' => app(ChartData::class)->monteCarlo(report: $monteCarlo),
        ]);
    }

    /**
     * Loading placeholder shown while the tab is computed.
     */
    public function placeholder(): View
    {
        return view(view: 'livewire.analytics.placeholder');
    }
}
