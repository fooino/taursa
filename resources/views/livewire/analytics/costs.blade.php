<div class="space-y-5">
@php
    $fmt = static fn (string|null $value): string => $value === null ? '—' : numberFormat($value);
@endphp

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
    <x-ui.stat
        label="Total commission"
        title="How much did my broker charge in commission?"
        formula="Total Commission = Sum of commission across closed trades"
        :value="$currency.' '.$fmt($costs->totalCommission)"
        :hint="$costs->commissionSharePercent !== null ? 'Share of total costs '.$fmt($costs->commissionSharePercent).'%' : 'No commission recorded'"
        icon="wallet"
    />

    <x-ui.stat
        label="Net swap"
        title="How much did overnight financing help or cost me?"
        formula="Net Swap = Swap credits − Swap paid"
        :value="$currency.' '.$fmt($costs->totalSwap)"
        :hint="'Paid '.$currency.' '.$fmt($costs->swapPaid).' · Earned '.$currency.' '.$fmt($costs->swapCredit)"
        :tone="greaterThan($costs->totalSwap, 0) ? 'positive' : (lessThan($costs->totalSwap, 0) ? 'negative' : 'neutral')"
        icon="clock"
    />

    <x-ui.stat
        label="Total costs"
        title="What did commission and swap cost me in total?"
        formula="Total Costs = Commission + Swap paid − Swap credits"
        :value="$currency.' '.$fmt($costs->totalCost)"
        :hint="$costs->commissionSharePercent !== null && $costs->swapSharePercent !== null ? 'Commission '.$fmt($costs->commissionSharePercent).'% · Swap '.$fmt($costs->swapSharePercent).'%' : 'No costs recorded'"
        :tone="greaterThan($costs->totalCost, 0) ? 'negative' : (lessThan($costs->totalCost, 0) ? 'positive' : 'neutral')"
        icon="shield"
    />

    <x-ui.stat
        label="Cost drag"
        title="How much of my gross profit goes to commission and swap?"
        formula="Cost Drag % = Total Costs ÷ Gross Profit × 100"
        :value="$costs->costPercentOfGrossProfit !== null ? $fmt($costs->costPercentOfGrossProfit).'%' : '—'"
        :hint="$costs->commissionPercentOfGrossProfit !== null && $costs->swapPercentOfGrossProfit !== null ? 'Commission '.$fmt($costs->commissionPercentOfGrossProfit).'% · Swap '.$fmt($costs->swapPercentOfGrossProfit).'% of gross' : 'No gross profit to compare'"
        icon="chart"
    />

    <x-ui.stat
        label="Avg cost per trade"
        title="What does an average closed trade cost in commission and swap?"
        formula="Avg Cost per Trade = Total Costs ÷ Closed Trades"
        :value="$costs->avgCostPerTrade !== null ? $currency.' '.$fmt($costs->avgCostPerTrade) : '—'"
        :hint="'Across '.$costs->totalTrades.' closed trades'"
        icon="layers"
    />

    <x-ui.stat
        label="Trades with costs"
        title="How many closed trades had a commission or swap charge?"
        formula="Count of trades where commission > 0 or swap ≠ 0"
        :value="$costs->tradesWithCosts.' / '.$costs->totalTrades"
        hint="Closed trades with commission or swap"
        icon="target"
    />
</div>

<div class="grid gap-5 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
    <x-ui.card title="Costs by symbol" description="Where commission and swap are coming from.">
        @if ($costs->rows === [])
            <p class="py-6 text-center text-[12px] text-muted">No closed trades in this filter.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] border-collapse text-left text-[14px]">
                    <thead>
                        <tr class="border-b border-line text-[12px] uppercase tracking-[0.12em] text-muted">
                            <th class="py-2 pr-3 font-medium">Symbol</th>
                            <th class="px-3 py-2 text-right font-medium">Trades</th>
                            <th class="px-3 py-2 text-right font-medium">Commission</th>
                            <th class="px-3 py-2 text-right font-medium">Swap</th>
                            <th class="px-3 py-2 text-right font-medium">Total cost</th>
                            <th class="py-2 pl-3 text-right font-medium">% of gross</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($costs->rows as $row)
                            <tr>
                                <td class="py-2.5 pr-3 font-medium text-ink">{{ $row->label }}</td>
                                <td class="tabular px-3 py-2.5 text-right text-muted">{{ $row->count }}</td>
                                <td class="tabular px-3 py-2.5 text-right text-muted">{{ $currency }} {{ $fmt($row->commission) }}</td>
                                <td class="tabular px-3 py-2.5 text-right {{ greaterThan($row->swap, 0) ? 'text-positive' : (lessThan($row->swap, 0) ? 'text-negative' : 'text-muted') }}">
                                    {{ $currency }} {{ $fmt($row->swap) }}
                                </td>
                                <td class="tabular px-3 py-2.5 text-right font-semibold {{ greaterThan($row->totalCost, 0) ? 'text-negative' : (lessThan($row->totalCost, 0) ? 'text-positive' : 'text-muted') }}">
                                    {{ $currency }} {{ $fmt($row->totalCost) }}
                                </td>
                                <td class="tabular py-2.5 pl-3 text-right text-muted">
                                    {{ $row->costPercentOfGrossProfit !== null ? $fmt($row->costPercentOfGrossProfit).'%' : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <section class="border border-line bg-surface">
        <div class="border-b border-line px-5 py-4">
            <p class="text-[12px] font-semibold uppercase tracking-[0.16em] text-brand">Cost pressure</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Total cost by symbol</h2>
        </div>
        <div class="h-[300px] p-4">
            <canvas data-chart="{{ json_encode($costChart) }}" data-chart-key="analytics-costs"></canvas>
        </div>
    </section>
</div>
</div>
