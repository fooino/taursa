<div class="space-y-5">
@php
    $fmt = static fn (?string $value, int $precision = 2): string => $value === null ? '—' : numberFormat($value);
    $pnlTone = greaterThan($summary->netPnl, 0) ? 'positive' : (lessThan($summary->netPnl, 0) ? 'negative' : 'neutral');
@endphp

@if ($summary->totalTrades < 20)
    <x-ui.alert variant="warning">
        This view is based on {{ $summary->totalTrades }} closed {{ Illuminate\Support\Str::plural('trade', $summary->totalTrades) }}. Treat the percentages as a hypothesis until the sample grows to roughly 20–30 trades.
    </x-ui.alert>
@endif

<x-analytics.metric-health :standards="$standards" />

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat
        label="Net P&L"
        title="How much money have I made or lost after all costs?"
        formula="Net P&L = Sum of profit and loss after commission and swap"
        :value="$summary->currency.' '.$fmt($summary->netPnl)"
        :hint="'Profit '.$summary->currency.' '.$fmt($summary->grossProfit).' · Loss '.$summary->currency.' '.$fmt($summary->grossLoss)"
        :tone="$pnlTone"
        icon="chart"
    />

    <x-ui.stat
        label="Ending balance"
        title="What would my account balance be after these trades?"
        formula="Ending Balance = Starting Balance + Net P&L"
        :value="$summary->currency.' '.$fmt($summary->endingBalance)"
        :hint="'Started from '.$summary->currency.' '.$fmt($summary->startingBalance)"
        icon="wallet"
    />

    <x-ui.stat
        label="Avg win"
        title="How much do I usually win when a trade is right?"
        formula="Average Win = Total Profit ÷ Winning Trades"
        :value="$summary->avgWin !== null ? $summary->currency.' '.$fmt($summary->avgWin) : '—'"
        hint="Per winning trade"
        tone="positive"
        icon="wallet"
    />

    <x-ui.stat
        label="Avg loss"
        title="How much do I usually lose when a trade is wrong?"
        formula="Average Loss = Total Loss ÷ Losing Trades"
        :value="$summary->avgLoss !== null ? $summary->currency.' '.$fmt($summary->avgLoss) : '—'"
        hint="Per losing trade"
        tone="negative"
        icon="arrow-down-right"
    />

    <x-ui.stat
        label="Win / loss streaks"
        title="What was my longest winning run, longest losing run, and where does my current streak stand?"
        formula="Streaks count consecutive closed trades with the same outcome."
        :value="$summary->maxWinStreak.'W / '.$summary->maxLossStreak.'L'"
        :hint="'Current streak '.($summary->currentStreak > 0 ? $summary->currentStreak.'W' : ($summary->currentStreak < 0 ? abs($summary->currentStreak).'L' : '—'))"
        icon="layers"
    />

    <x-ui.stat
        label="Average hold"
        title="How long do I usually keep a trade open from entry to exit?"
        formula="Average Hold = Total Trade Duration ÷ Closed Trades"
        :value="$summary->avgHoldSeconds ? intdiv($summary->avgHoldSeconds, 3600).'h '.intdiv($summary->avgHoldSeconds % 3600, 60).'m' : '—'"
        hint="Entry to exit"
        icon="clock"
    />

    <x-ui.stat
        label="Stop moves / Risk-free / Partials"
        title="How often did I manage a trade after entry by moving my stop, lowering risk, or taking partial profit?"
        formula="Counts of trades with a stop move, risk-free stop, or partial exit."
        :value="$summary->movedStopCount.' / '.$summary->riskFreeCount.' / '.$summary->partialExitCount"
        hint="Stop moved / risk-free / partial exits"
        icon="shield"
    />

    <x-ui.stat
        label="Avg MAE / MFE"
        title="How far do trades usually move against me (MAE) and in my favor (MFE) after I enter?"
        formula="MAE / MFE = Worst adverse / best favorable price excursion in R multiples"
        :value="($fmt($summary->avgMaeR)).' / '.($fmt($summary->avgMfeR)).'R'"
        hint="Adverse / favorable excursion in R"
        icon="camera"
    />
</div>

@if ($baseline !== null)
<section class="border border-line bg-surface">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
        <div>
            <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Against baseline</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Current period vs previous {{ $baseline->baselineDays }} days</h2>
        </div>
        @if ($baseline->lowSample)
            <x-ui.badge variant="warning">Low sample · {{ $baseline->current->totalTrades }} vs {{ $baseline->baseline->totalTrades }}</x-ui.badge>
        @else
            <x-ui.badge variant="neutral">{{ $baseline->current->totalTrades }} vs {{ $baseline->baseline->totalTrades }} trades</x-ui.badge>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[600px] border-collapse text-left text-[14px]">
            <thead>
                <tr class="border-b border-line text-[12px] uppercase tracking-[0.12em] text-muted">
                    <th class="px-5 py-2 font-medium">Metric</th>
                    <th class="px-3 py-2 text-right font-medium">Current</th>
                    <th class="px-3 py-2 text-right font-medium">Baseline</th>
                    <th class="px-5 py-2 text-right font-medium">Change</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($baseline->metrics as $metric)
                    @php
                        $delta = $metric->deltaPercent;
                        $isImprovement = $delta !== null && ($metric->higherIsBetter ? greaterThan($delta, 0) : lessThan($delta, 0));
                        $isRegression = $delta !== null && ($metric->higherIsBetter ? lessThan($delta, 0) : greaterThan($delta, 0));
                    @endphp
                    <tr>
                        <td class="px-5 py-2.5 text-muted">{{ $metric->label }}</td>
                        <td class="tabular px-3 py-2.5 text-right font-medium text-ink">{{ $metric->current }}</td>
                        <td class="tabular px-3 py-2.5 text-right text-muted">{{ $metric->baseline }}</td>
                        <td class="tabular px-5 py-2.5 text-right font-medium {{ $isImprovement ? 'text-positive' : ($isRegression ? 'text-negative' : 'text-muted') }}">
                            @if ($delta === null)
                                —
                            @else
                                {{ greaterThan($delta, 0) ? '+' : '' }}{{ $fmt($delta, 1) }}%
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif

@if ($selectedAccount && $guardrailChart)
    <section class="border border-brand/25 bg-brand/5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-brand/20 px-5 py-4">
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Prop guardrails</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">{{ $selectedAccount->name }} · current balance vs limits</h2>
            </div>
            <div class="flex flex-wrap gap-3 text-right text-[12px]">
                <div><p class="text-muted">Current</p><p class="tabular text-ink">USD {{ $fmt($selectedAccount->current_balance) }}</p></div>
                <div><p class="text-muted">Max floor</p><p class="tabular text-negative">{{ $fmt($selectedAccount->maxDrawdownFloor()) }}</p></div>
                <div><p class="text-muted">Daily floor</p><p class="tabular text-warning">{{ $fmt($selectedAccount->dailyDrawdownFloor()) }}</p></div>
                <div><p class="text-muted">Target</p><p class="tabular text-positive">{{ $fmt($selectedAccount->targetLevel()) }}</p></div>
            </div>
        </div>
        <div class="h-[300px] p-4">
            <canvas data-chart="{{ json_encode($guardrailChart) }}" data-chart-key="analytics-guardrails"></canvas>
        </div>
        <p class="border-t border-brand/15 px-5 py-3 text-[12px] text-muted">Daily floor appears after the hourly prop calculation has run for today.</p>
    </section>
@endif

<div class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)]">
    <section class="border border-line bg-surface">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <div>
                <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Equity</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">The result curve</h2>
            </div>
            <span class="text-[12px] uppercase tracking-[0.12em] text-muted">{{ $summary->currency }}</span>
        </div>
        <div class="h-[300px] p-4">
            <canvas data-chart="{{ json_encode($equityChart) }}" data-chart-key="analytics-equity"></canvas>
        </div>
    </section>

    <section class="border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Distribution</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">R multiples</h2>
        </div>
        <div class="h-[300px] p-4">
            <canvas data-chart="{{ json_encode($rChart) }}" data-chart-key="analytics-r"></canvas>
        </div>
    </section>
</div>
</div>
