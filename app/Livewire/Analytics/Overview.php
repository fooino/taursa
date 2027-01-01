<?php

namespace App\Livewire\Analytics;

use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Services\Analytics\MetricStandards;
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

        if ($trades->isEmpty()) {
            return view(view: 'livewire.analytics.empty-state');
        }

        $selectedAccount = app(SelectedAccount::class)->account();
        $equityCurve = $analytics->equityCurve(trades: $trades);

        $charts = app(ChartData::class);
        $summary = $analytics->summarize(trades: $trades, equityCurve: $equityCurve);

        return view(
            view: 'livewire.analytics.overview',
            data: [
                'summary'         => $summary,
                'standards'       => app(MetricStandards::class)->evaluate(summary: $summary),
                'baseline'        => $this->baselineDays === null ? null : $analytics->compare(filter: $filter, baselineDays: $this->baselineDays),
                'selectedAccount' => $selectedAccount,
                'guardrailChart'  => $selectedAccount->maxDrawdownFloor() !== null || $selectedAccount->dailyDrawdownFloor() !== null || $selectedAccount->targetLevel() !== null
                    ? $charts->accountGuardrails(equityCurve: $equityCurve, account: $selectedAccount)
                    : null,
                'equityChart' => $charts->equity(equityCurve: $equityCurve),
                'rChart'      => $charts->rDistribution(rDistribution: $analytics->rDistribution(trades: $trades)),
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
