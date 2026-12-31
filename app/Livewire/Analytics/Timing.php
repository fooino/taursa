<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Timing extends Component
{
    use Concerns\HasReportFilter;

    /**
     * Render the timing tab.
     */
    public function render(): View
    {
        $analytics = app(AnalyticsService::class);
        $filter = $this->filter();
        $trades = $analytics->trades(filter: $filter);
        $account = $analytics->account(filter: $filter, trades: $trades);

        return view(view: 'livewire.analytics.timing', data: [
            'currency'   => $account->currency,
            'breakdowns' => [
                'weekday' => $analytics->weekdayBreakdown(trades: $trades, timezone: $filter->timezone),
                'hour'    => $analytics->hourBreakdown(trades: $trades, timezone: $filter->timezone),
            ],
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
