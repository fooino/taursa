<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use App\Support\Accounts\SelectedAccount;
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

        if ($trades->isEmpty()) {
            return view(view: 'livewire.analytics.empty-state');
        }

        $account = app(SelectedAccount::class)->account();

        return view(
            view: 'livewire.analytics.timing',
            data: [
                'currency'   => $account->currency,
                'breakdowns' => [
                    'weekday' => $analytics->weekdayBreakdown(trades: $trades),
                    'hour'    => $analytics->hourBreakdown(trades: $trades),
                ],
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
