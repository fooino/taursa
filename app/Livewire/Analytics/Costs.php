<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Costs extends Component
{
    use Concerns\HasReportFilter;

    /**
     * Render the costs tab.
     */
    public function render(): View
    {
        $analytics = app(AnalyticsService::class);
        $trades = $analytics->trades(filter: $this->filter());

        if ($trades->isEmpty()) {
            return view(view: 'livewire.analytics.empty-state');
        }

        $costs = $analytics->costs(trades: $trades);
        $account = app(SelectedAccount::class)->account();

        return view(view: 'livewire.analytics.costs', data: [
            'currency'  => $account->currency,
            'costs'     => $costs,
            'costChart' => app(ChartData::class)->costBreakdown(rows: $costs->rows),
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
