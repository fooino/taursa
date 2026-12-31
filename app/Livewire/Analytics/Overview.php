<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Overview extends Component
{
    use Concerns\HasReportFilter;

    /**
     * Render the overview tab.
     */
    public function render(): View
    {
        $analytics = app(AnalyticsService::class);
        $filter = $this->filter();
        $trades = $analytics->trades(filter: $filter);
        $account = $analytics->account(filter: $filter, trades: $trades);
        $equityCurve = $analytics->equityCurve(
            trades: $trades,
            startingBalance: $analytics->startingBalance(account: $account),
            timezone: $filter->timezone,
        );
        $selectedAccount = app(SelectedAccount::class)->account();
        $charts = app(ChartData::class);

        return view(view: 'livewire.analytics.overview', data: [
            'summary'         => $analytics->summarize(trades: $trades, equityCurve: $equityCurve, account: $account),
            'baseline'        => $analytics->compare(filter: $filter, baselineDays: $this->baselineDays),
            'selectedAccount' => $selectedAccount,
            'guardrailChart'  => $selectedAccount !== null && ($selectedAccount->maxDrawdownFloor() !== null || $selectedAccount->dailyDrawdownFloor() !== null || $selectedAccount->targetLevel() !== null)
                ? $charts->accountGuardrails(equityCurve: $equityCurve, account: $selectedAccount)
                : null,
            'equityChart' => $charts->equity(equityCurve: $equityCurve),
            'rChart'      => $charts->rDistribution(rDistribution: $analytics->rDistribution(trades: $trades)),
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
