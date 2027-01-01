<?php

namespace App\Livewire\Analytics;

use App\Enums\TradeEmotionPhase;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\ChartData;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Livewire\Component;

final class Behavior extends Component
{
    use Concerns\HasReportFilter;

    /**
     * Render the behavior tab.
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
        $exitEfficiency = $analytics->exitEfficiency(trades: $trades);
        $charts = app(ChartData::class);

        return view(
            view: 'livewire.analytics.behavior',
            data: [
                'currency'         => $account->currency,
                'management'       => $analytics->management(trades: $trades),
                'exitEfficiency'   => $exitEfficiency,
                'concentration'    => $analytics->concentration(trades: $trades),
                'emotionBreakdown' => [
                    'before' => $analytics->emotionBreakdown(trades: $trades, phase: TradeEmotionPhase::Before),
                    'after'  => $analytics->emotionBreakdown(trades: $trades, phase: TradeEmotionPhase::After),
                ],
                'exitChart'   => $charts->exitEfficiency(report: $exitEfficiency),
                'paretoChart' => $charts->pareto(trades: $trades),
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
