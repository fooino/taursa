<div class="space-y-5">
@php
    $fmt = static fn (?string $value, int $precision = 2): string => $value === null ? '—' : numberFormat($value);
@endphp



<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
    <x-ui.stat
        label="Std dev (R)"
        title="How widely do my trade results swing around my average R?"
        formula="Standard Deviation = Spread of R multiples around Average R"
        :value="$fmt($advanced->standardDeviationR)"
        hint="Spread of trade results in R"
        icon="chart"
    />

    <x-ui.stat
        label="Sortino"
        title="Am I being rewarded for the downside risk I take?"
        formula="Sortino Ratio = Average R ÷ Downside Deviation"
        :value="$fmt($advanced->sortinoRatio)"
        hint="Return per unit of downside risk"
        icon="shield"
    />

    <x-ui.stat
        label="Sharpe"
        title="How much return am I getting for the overall volatility I take?"
        formula="Sharpe Ratio = Average R ÷ Standard Deviation"
        :value="$fmt($advanced->sharpeRatio)"
        hint="Return per unit of total volatility"
        icon="layers"
    />

    <x-ui.stat
        label="Avg Updraw"
        title="How much of the way to my target do winning moves usually cover?"
        formula="Avg Updraw % = Average (favorable move ÷ planned target distance) × 100"
        :value="$advanced->averageUpdrawPercent !== null ? $fmt($advanced->averageUpdrawPercent, 1).'%' : '—'"
        hint="Target progress reached (MFE)"
        icon="target"
    />

    <x-ui.stat
        label="Avg Drawdown"
        title="How close do trades usually come to my stop loss?"
        formula="Avg Drawdown % = Average (adverse move ÷ initial risk distance) × 100"
        :value="$advanced->averageDrawdownPercent !== null ? $fmt($advanced->averageDrawdownPercent, 1).'%' : '—'"
        hint="Risk used before reversing (MAE)"
        icon="arrow-down-right"
    />
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Planned R:R quality" description="Required win rate versus the win rate you actually achieved in each planned R:R band.">
        @if ($advanced->rrrBuckets === [])
            <p class="py-6 text-center text-[12px] text-muted">No planned R:R data. Add a take profit to the plan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] border-collapse text-left text-[14px]">
                    <thead>
                        <tr class="border-b border-line text-[12px] uppercase tracking-[0.12em] text-muted">
                            <th class="py-2 pr-3 font-medium">Plan R:R</th>
                            <th class="px-3 py-2 text-right font-medium">Trades</th>
                            <th class="px-3 py-2 text-right font-medium">Required win</th>
                            <th class="px-3 py-2 text-right font-medium">Actual win</th>
                            <th class="py-2 pl-3 text-right font-medium">Signal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($advanced->rrrBuckets as $bucket)
                            <tr>
                                <td class="py-2.5 pr-3 text-ink">{{ $bucket->label }}</td>
                                <td class="tabular px-3 py-2.5 text-right text-muted">{{ $bucket->count }}</td>
                                <td class="tabular px-3 py-2.5 text-right text-muted">{{ $fmt($bucket->requiredWinRate, 1) }}%</td>
                                <td class="tabular px-3 py-2.5 text-right font-medium text-ink">{{ $fmt($bucket->actualWinRate, 1) }}%</td>
                                <td class="py-2.5 pl-3 text-right">
                                    <x-ui.badge :variant="$bucket->status === 'green' ? 'positive' : ($bucket->status === 'amber' ? 'warning' : 'negative')">
                                        {{ $bucket->status === 'green' ? 'Above' : ($bucket->status === 'amber' ? 'Borderline' : 'Below') }}
                                    </x-ui.badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-[12px] leading-4 text-muted">A heuristic, not a prediction: required win rate assumes a full −1R loss. The future position-score system can replace this with your own scoring model.</p>
        @endif
    </x-ui.card>

    <x-ui.card title="Monte Carlo" description="Resampled equity paths from your historical R multiples. Not a forecast.">
        @if ($mc->hasData())
            <div class="grid grid-cols-3 gap-2 border-b border-line pb-4">
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] uppercase tracking-[0.1em] text-muted">Median final</p>
                        <x-ui.popover
                            title="Where does the middle simulated path end?"
                            formula="Median final R across simulated paths"
                        />
                    </div>
                    <p class="tabular mt-1 text-sm font-semibold text-brand">{{ $fmt($mc->medianFinalR, 1) }}R</p>
                    <p class="mt-0.5 text-[11px] text-muted">Typical simulated outcome</p>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] uppercase tracking-[0.1em] text-muted">95th DD</p>
                        <x-ui.popover
                            title="How bad could the drawdown get in a rough simulation?"
                            formula="95th percentile max drawdown across simulated paths"
                        />
                    </div>
                    <p class="tabular mt-1 text-sm font-semibold text-negative">{{ $fmt($mc->p95Drawdown, 1) }}R</p>
                    <p class="mt-0.5 text-[11px] text-muted">Worst 5% simulated drawdown</p>
                </div>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-[12px] uppercase tracking-[0.1em] text-muted">Paths</p>
                        <x-ui.popover
                            title="How many simulated versions of my trade sequence were run?"
                            formula="Number of Monte Carlo resampled paths"
                        />
                    </div>
                    <p class="tabular mt-1 text-sm font-semibold text-muted">{{ $mc->paths }}</p>
                    <p class="mt-0.5 text-[11px] text-muted">Simulation runs</p>
                </div>
            </div>
            <div class="mt-3 h-[260px]">
                <canvas data-chart="{{ json_encode($monteCarloChart) }}" data-chart-key="analytics-montecarlo"></canvas>
            </div>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($mc->finalDistribution as $bucket)
                    <span class="border border-line px-2 py-1 text-[12px] text-muted">{{ $bucket->label }}: {{ $bucket->count }}</span>
                @endforeach
            </div>
            @if ($mc->lowSample)
                <p class="mt-3 text-[12px] leading-4 text-warning">Only {{ $mc->sampleSize }} R observations. The simulation is illustrative until the sample grows.</p>
            @endif
        @else
            <p class="py-8 text-center text-[12px] leading-5 text-muted">At least five closed trades with an R multiple are needed to run the simulation.</p>
        @endif
    </x-ui.card>
</div>

<p class="text-[12px] leading-4 text-muted">
    Standard deviation, Sortino and Sharpe are per-trade, not annualized. Updraw/Drawdown require MFE/MAE and a planned target/stop; imported MT5 trades usually lack those excursions until entered manually.
</p>
</div>
