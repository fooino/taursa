<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Performance extends Component
{
    use Concerns\HasReportFilter;

    /**
     * Render the performance tab.
     */
    public function render(): View
    {
        $analytics = app(AnalyticsService::class);
        $filter = $this->filter();
        $trades = $analytics->trades(filter: $filter);

        if ($trades->isEmpty()) {
            return view(view: 'livewire.analytics.empty-state');
        }

        $account = app(SelectedAccount::class)->account();
        $breakdowns = [
            'symbol'     => $analytics->symbolBreakdown(trades: $trades),
            'tag'        => $analytics->tagBreakdown(trades: $trades),
            'risk'       => $analytics->riskBreakdown(trades: $trades),
            'direction'  => $analytics->directionBreakdown(trades: $trades),
            'order_type' => $analytics->orderTypeBreakdown(trades: $trades),
        ];
        
        $charts = app(ChartData::class);

        return view(
            view: 'livewire.analytics.performance',
            data: [
                'breakdowns'  => $breakdowns,
                'currency'    => $account->currency,
                'symbolChart' => $charts->breakdown(rows: $breakdowns['symbol']),
                'riskChart'   => $charts->breakdown(rows: $breakdowns['risk']),
            ]
        );
    }

    /**
     * Loading placeholder shown while the tab is computed.
     */
    public function placeholder(): View
    {
        return view(view: 'livewire.analytics.placeholder');
    }
}
