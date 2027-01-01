<div class="space-y-5">
@php
    $fmt = static fn (string|null $value): string => $value === null ? '—' : numberFormat($value);
@endphp

@php
    $exit = $exitEfficiency;
@endphp

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Management analysis" description="Does your intervention help or hurt?">
        <div class="space-y-4">
            @foreach ([
                ['Stop loss', $management->stopMoved, $management->stopNotMoved],
                ['Risk-free', $management->riskFree, $management->notRiskFree],
                ['Partial exits', $management->partialExits, $management->noPartialExits],
            ] as [$label, $with, $without])
                <div class="grid grid-cols-[86px_1fr] gap-3 border-b border-line pb-4 last:border-0 last:pb-0">
                    <p class="text-[12px] font-semibold uppercase tracking-[0.1em] text-muted">{{ $label }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([$with, $without] as $behavior)
                            <div>
                                <p class="truncate text-[12px] text-muted">{{ $behavior->label }}</p>
                                <p class="tabular mt-0.5 text-sm font-semibold {{ greaterThan($behavior->netPnl, 0) ? 'text-positive' : (lessThan($behavior->netPnl, 0) ? 'text-negative' : 'text-muted') }}">{{ $fmt($behavior->netPnl) }}</p>
                                <p class="text-[12px] text-muted">{{ $behavior->count }} trades · {{ $behavior->avgR !== null ? $fmt($behavior->avgR).'R avg' : '—' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Exit efficiency" description="How much of the favorable excursion did you keep?">
        @if ($exit->hasData())
            <div class="grid grid-cols-3 gap-2 border-b border-line pb-4">
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] uppercase tracking-[0.1em] text-muted">Average capture</p>
                        <x-ui.popover
                            title="Of the best move available, how much did I actually keep?"
                            formula="Average Capture = Realized R ÷ MFE R × 100"
                        />
                    </div>
                    <p class="tabular mt-1 text-sm font-semibold text-brand">{{ $fmt($exit->averageCapturePercent) }}%</p>
                    <p class="mt-0.5 text-[11px] text-muted">Realized vs best move</p>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] uppercase tracking-[0.1em] text-muted">Early exits</p>
                        <x-ui.popover
                            title="How often did I leave at least 1R on the table?"
                            formula="Count of trades where MFE ≥ 1R but realized R < 1R"
                        />
                    </div>
                    <p class="tabular mt-1 text-sm font-semibold text-warning">{{ $exit->earlyExits }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Exited before 1R despite more available</p>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] uppercase tracking-[0.1em] text-muted">Left on table</p>
                        <x-ui.popover
                            title="How much more could I have made if I exited at the best point?"
                            formula="Left on Table = Sum of (MFE R − Realized R)"
                        />
                    </div>
                    <p class="tabular mt-1 text-sm font-semibold text-muted">{{ $fmt($exit->totalLeftR) }}R</p>
                    <p class="mt-0.5 text-[11px] text-muted">Uncaptured favorable move</p>
                </div>
            </div>
            <div class="mt-3 h-[260px]">
                <canvas data-chart="{{ json_encode($exitChart) }}" data-chart-key="analytics-exit"></canvas>
            </div>
            <p class="mt-2 text-[12px] leading-4 text-muted">Only trades with a manually recorded MFE are shown. MT5 imports do not include MFE/MAE.</p>
        @else
            <p class="py-8 text-center text-[12px] leading-5 text-muted">
                No MFE data yet. Enter MFE on a trade to see the exit-efficiency scatter.<br>
                MT5 imports do not provide MFE/MAE.
            </p>
        @endif
    </x-ui.card>
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Emotion before entry" description="Performance when this state was selected.">
        <x-ui.breakdown-table :rows="$emotionBreakdown['before']" :currency="$currency" />
    </x-ui.card>

    <x-ui.card title="Emotion after close" description="The state you finished in is data too.">
        <x-ui.breakdown-table :rows="$emotionBreakdown['after']" :currency="$currency" />
    </x-ui.card>
</div>

<x-ui.card title="Profit concentration" description="Am I profitable, or is one lucky trade carrying the result?">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat
            label="Net without top 1"
            title="What would my net result be if my single best trade was removed?"
            formula="Net Without Top 1 = Net P&L − Largest Winning Trade"
            :value="$currency.' '.$fmt($concentration->netWithoutTop1)"
            :hint="'Total net P&L '.$currency.' '.$fmt($concentration->netPnl)"
            :tone="lessThan($concentration->netWithoutTop1, 0) ? 'negative' : 'positive'"
            icon="chart"
        />

        <x-ui.stat
            label="Net without top 3"
            title="How much profit remains if my three best trades were removed?"
            formula="Net Without Top 3 = Net P&L − Three Largest Winning Trades"
            :value="$currency.' '.$fmt($concentration->netWithoutTop3)"
            :hint="'Top 5% share of profit '.$fmt($concentration->topFivePercentShare).'%'"
            icon="layers"
        />

        <x-ui.stat
            label="Largest winner share"
            title="How much of my total profit comes from my single best trade?"
            formula="Largest Winner Share = Largest Winning Trade ÷ Gross Profit × 100"
            :value="$concentration->largestWinnerShare !== null ? $fmt($concentration->largestWinnerShare).'%' : '—'"
            :hint="'Best trade '.$currency.' '.$fmt($concentration->largestWinner)"
            icon="target"
        />

        <x-ui.stat
            label="Trades for 50% / 80%"
            title="How many trades did it take to make 50% and 80% of my gross profit?"
            formula="Count of top trades whose cumulative profit reaches 50% / 80% of gross profit"
            :value="($concentration->tradesFor50Percent ?? '—').' / '.($concentration->tradesFor80Percent ?? '—')"
            hint="Trades needed to reach each share"
            icon="more"
        />
    </div>

    <div class="mt-5 h-[280px]">
        <canvas data-chart="{{ json_encode($paretoChart) }}" data-chart-key="analytics-pareto"></canvas>
    </div>
    <p class="mt-2 text-[12px] leading-4 text-muted">Top 30 trades by net P&amp;L, with cumulative contribution. A high dependence on a few winners is a risk, not automatically a problem.</p>
</x-ui.card>
</div>
