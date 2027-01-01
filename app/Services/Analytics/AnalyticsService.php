<?php

namespace App\Services\Analytics;

use App\Domain\Data\AdvancedMetrics;
use App\Domain\Data\BaselineComparison;
use App\Domain\Data\BehaviorComparison;
use App\Domain\Data\BreakdownRow;
use App\Domain\Data\ConcentrationReport;
use App\Domain\Data\CostBreakdownRow;
use App\Domain\Data\CostReport;
use App\Domain\Data\DistributionBucket;
use App\Domain\Data\EquityPoint;
use App\Domain\Data\ExitEfficiencyPoint;
use App\Domain\Data\ExitEfficiencyReport;
use App\Domain\Data\ManagementSummary;
use App\Domain\Data\MetricDelta;
use App\Domain\Data\MonteCarloReport;
use App\Domain\Data\PerformanceReport;
use App\Domain\Data\PerformanceSummary;
use App\Domain\Data\ReportFilter;
use App\Domain\Services\ExcursionCalculator;
use App\Enums\TradeEmotionPhase;
use App\Models\Trade;
use App\Support\Accounts\SelectedAccount;
use App\Support\Timezone\TimezoneContext;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Collection;

final readonly class AnalyticsService
{
    public function __construct(
        private ExcursionCalculator $excursionCalculator,
        private AdvancedMetricsCalculator $advancedMetricsCalculator,
        private MonteCarloSimulator $monteCarloSimulator,
    ) {}

    /**
     * Build the full performance report for a filter.
     */
    public function build(ReportFilter $filter): PerformanceReport
    {
        $trades = $this->trades(filter: $filter);
        $equityCurve = $this->equityCurve(trades: $trades);

        return new PerformanceReport(
            summary: $this->summarize(trades: $trades, equityCurve: $equityCurve),
            equityCurve: $equityCurve,
            rDistribution: $this->rDistribution(trades: $trades),
            breakdowns: [
                'symbol'         => $this->symbolBreakdown(trades: $trades),
                'tag'            => $this->tagBreakdown(trades: $trades),
                'emotion_before' => $this->emotionBreakdown(trades: $trades, phase: TradeEmotionPhase::Before),
                'emotion_after'  => $this->emotionBreakdown(trades: $trades, phase: TradeEmotionPhase::After),
                'risk'           => $this->riskBreakdown(trades: $trades),
                'direction'      => $this->directionBreakdown(trades: $trades),
                'order_type'     => $this->orderTypeBreakdown(trades: $trades),
                'weekday'        => $this->weekdayBreakdown(trades: $trades),
                'hour'           => $this->hourBreakdown(trades: $trades),
            ],
            management: $this->management(trades: $trades),
            exitEfficiency: $this->exitEfficiency(trades: $trades),
            concentration: $this->concentration(trades: $trades),
            advanced: $this->advancedMetrics(trades: $trades),
            monteCarlo: $this->monteCarlo(trades: $trades),
            rows: $trades,
        );
    }

    /**
     * Load closed trades for a report filter.
     *
     * @return Collection<int, Trade>
     */
    public function trades(ReportFilter $filter): Collection
    {
        return Trade::query()
            ->with([
                'symbol:id,name',
                'account',
                'tags:id,name,color',
                'emotionsBefore:id,name,emoji',
                'emotionsAfter:id,name,emoji',
            ])
            ->withCount([
                'stopLossAdjustments',
                'exits',
            ])
            ->forAccount($filter->accountId)
            ->forSymbol($filter->symbolId)
            ->forTag($filter->tagId)
            ->closedBetween($filter->fromUtc, $filter->toUtc)
            ->closed()
            ->orderBy('closed_at')
            ->get();
    }

    /**
     * Create the equity and drawdown curve.
     *
     * @param  Collection<int, Trade>  $trades
     * @return list<EquityPoint>
     */
    public function equityCurve(Collection $trades): array
    {
        $startingBalance = number(app(SelectedAccount::class)->account()->balance);
        $timezone = app(TimezoneContext::class)->get();

        $equity = $startingBalance;
        $peak = $startingBalance;

        $points = [
            new EquityPoint(
                label: 'Start',
                equity: $equity,
                drawdown: '0',
                drawdownPercent: '0',
            )
        ];

        foreach ($trades as $trade) {

            $equity = sum($equity, $trade->net_pnl ?? '0');

            if (greaterThan($equity, $peak)) {
                $peak = $equity;
            }

            $drawdown = subtract($peak, $equity);
            $drawdownPercent = greaterThan($peak, 0) ? Numbers::calculated(divide(multiply($drawdown, 100), $peak)) : '0';

            $points[] = new EquityPoint(
                label: dateConvert($trade->closed_at, 'M j', 'UTC', $timezone),
                equity: $equity,
                drawdown: $drawdown,
                drawdownPercent: $drawdownPercent,
            );
        }

        return $points;
    }

    /**
     * Aggregate headline statistics.
     *
     * @param  list<EquityPoint>  $equityCurve
     */
    public function summarize(Collection $trades, array $equityCurve): PerformanceSummary
    {
        $account = app(SelectedAccount::class)->account();
        $total = count($trades);
        $startingBalance = number($account->balance);

        $wins = 0;
        $losses = 0;
        $breakevens = 0;
        $net = 0;
        $grossProfit = 0;
        $grossLoss = 0;
        $rSum = 0;
        $rCount = 0;
        $plannedSum = 0;
        $plannedCount = 0;
        $maeSum = 0;
        $maeCount = 0;
        $mfeSum = 0;
        $mfeCount = 0;
        $holdSum = 0;
        $holdCount = 0;
        $winStreak = 0;
        $lossStreak = 0;
        $maxWinStreak = 0;
        $maxLossStreak = 0;
        $currentStreak = 0;
        $movedStopCount = 0;
        $riskFreeCount = 0;
        $partialExitCount = 0;
        $maxDrawdown = 0;
        $maxDrawdownPercent = 0;
        $maxDrawdownPeak = $startingBalance;
        $maxEquity = $startingBalance;

        foreach ($trades as $trade) {

            $net = sum($net, ($trade->net_pnl ?? 0));

            if ($trade->isWin()) {

                $wins++;
                $grossProfit = sum($grossProfit, ($trade->net_pnl ?? 0));
                $winStreak++;
                $lossStreak = 0;

                //
            } elseif ($trade->isLoss()) {

                $losses++;
                $grossLoss = sum($grossLoss, $this->absolute(($trade->net_pnl ?? 0)));
                $lossStreak++;
                $winStreak = 0;

                //
            } else {

                $breakevens++;
                $winStreak = 0;
                $lossStreak = 0;
            }

            $maxWinStreak = max($maxWinStreak, $winStreak);
            $maxLossStreak = max($maxLossStreak, $lossStreak);
            $currentStreak = $winStreak > 0 ? $winStreak : -$lossStreak;

            if ($trade->r_multiple !== null) {
                $rSum = sum($rSum, $trade->r_multiple);
                $rCount++;
            }

            if ($trade->planned_rr !== null) {
                $plannedSum = sum($plannedSum, $trade->planned_rr);
                $plannedCount++;
            }

            if ($trade->initial_stop_loss !== null) {

                if ($trade->mae_price !== null) {

                    $maeSum = sum($maeSum, $this->excursionCalculator->calculate(
                        direction: $trade->direction,
                        entryPrice: $trade->entry_price,
                        initialStopLoss: $trade->initial_stop_loss,
                        price: $trade->mae_price,
                    ));

                    $maeCount++;
                }

                if ($trade->mfe_price !== null) {

                    $mfeSum = sum($mfeSum, $this->excursionCalculator->calculate(
                        direction: $trade->direction,
                        entryPrice: $trade->entry_price,
                        initialStopLoss: $trade->initial_stop_loss,
                        price: $trade->mfe_price,
                    ));

                    $mfeCount++;
                }
            }

            $holdSum += abs(strtotime($trade->closed_at . ' UTC') - strtotime($trade->opened_at . ' UTC'));
            $holdCount++;

            if ((int) $trade->stop_loss_adjustments_count > 0) {
                $movedStopCount++;
            }

            if ($trade->became_risk_free_at !== null) {
                $riskFreeCount++;
            }

            if ((int) $trade->exits_count > 1) {
                $partialExitCount++;
            }
        }

        foreach ($equityCurve as $point) {

            $pointPeak = sum($point->equity, $point->drawdown);

            if (greaterThan($pointPeak, $maxEquity)) {
                $maxEquity = $pointPeak;
            }

            if (greaterThan($point->drawdown, $maxDrawdown)) {
                $maxDrawdown = $point->drawdown;
                $maxDrawdownPeak = $pointPeak;
            }

            if (greaterThan($point->drawdownPercent, $maxDrawdownPercent)) {
                $maxDrawdownPercent = $point->drawdownPercent;
            }
        }

        if (isZero($maxDrawdown)) {
            $maxDrawdownPeak = $maxEquity;
        }

        $avgWin = $wins > 0 ? divide($grossProfit, $wins) : null;
        $avgLoss = $losses > 0 ? divide($grossLoss, $losses) : null;
        $payoffRatio = $avgWin !== null && $avgLoss !== null && greaterThan($avgLoss, 0) ? Numbers::calculated(divide($avgWin, $avgLoss)) : null;

        return new PerformanceSummary(
            totalTrades: $total,
            wins: $wins,
            losses: $losses,
            breakevens: $breakevens,
            netPnl: $net,
            grossProfit: $grossProfit,
            grossLoss: $grossLoss,
            profitFactor: greaterThan($grossLoss, 0) ? Numbers::calculated(divide($grossProfit, $grossLoss)) : null,
            winRate: $total > 0 ? Numbers::calculated(divide(multiply($wins, 100), $total)) : 0,
            avgR: $rCount > 0 ? Numbers::calculated(divide($rSum, $rCount)) : null,
            expectancy: $total > 0 ? divide($net, $total) : 0,
            avgWin: $avgWin,
            avgLoss: $avgLoss,
            payoffRatio: $payoffRatio,
            startingBalance: $startingBalance,
            endingBalance: sum($startingBalance, $net),
            maxDrawdown: $maxDrawdown,
            maxDrawdownPercent: $maxDrawdownPercent,
            maxDrawdownPeak: $maxDrawdownPeak,
            maxWinStreak: $maxWinStreak,
            maxLossStreak: $maxLossStreak,
            currentStreak: $currentStreak,
            avgMaeR: $maeCount > 0 ? Numbers::calculated(divide($maeSum, $maeCount)) : null,
            avgMfeR: $mfeCount > 0 ? Numbers::calculated(divide($mfeSum, $mfeCount)) : null,
            avgPlannedRr: $plannedCount > 0 ? Numbers::calculated(divide($plannedSum, $plannedCount)) : null,
            avgHoldSeconds: $holdCount > 0 ? intdiv($holdSum, $holdCount) : null,
            movedStopCount: $movedStopCount,
            riskFreeCount: $riskFreeCount,
            partialExitCount: $partialExitCount,
            currency: $account->currency,
        );
    }

    /**
     * Build the headline summary for an arbitrary filter.
     */
    public function summary(ReportFilter $filter): PerformanceSummary
    {
        $trades = $this->trades(filter: $filter);

        return $this->summarize(
            trades: $trades,
            equityCurve: $this->equityCurve(trades: $trades),
        );
    }

    /**
     * Compare the filtered period with the immediately preceding period.
     */
    public function compare(ReportFilter $filter, int $baselineDays = 30): BaselineComparison
    {
        $currentTo = $filter->toUtc ?? nowUtc();
        $currentFrom = $filter->fromUtc ?? utcAddDays($currentTo, -$baselineDays);
        $currentFromTs = strtotime($currentFrom . ' UTC');
        $currentToTs = strtotime($currentTo . ' UTC');
        $duration = max(1, $currentToTs - $currentFromTs);
        $baselineTo = $currentFrom;
        $baselineFrom = gmdate(STANDARD_DATE_TIME_FORMAT, $currentFromTs - $duration);

        $currentSummary = $this->summary(filter: new ReportFilter(
            accountId: $filter->accountId,
            symbolId: $filter->symbolId,
            tagId: $filter->tagId,
            fromUtc: $currentFrom,
            toUtc: $currentTo,
        ));

        $baselineSummary = $this->summary(filter: new ReportFilter(
            accountId: $filter->accountId,
            symbolId: $filter->symbolId,
            tagId: $filter->tagId,
            fromUtc: $baselineFrom,
            toUtc: $baselineTo,
        ));

        $metrics = [
            $this->metricDelta(label: 'Net P&L', current: $currentSummary->netPnl, baseline: $baselineSummary->netPnl, suffix: '', higherIsBetter: true),
            $this->metricDelta(label: 'Win rate', current: $currentSummary->winRate, baseline: $baselineSummary->winRate, suffix: '%', higherIsBetter: true),
            $this->metricDelta(label: 'Average R', current: $currentSummary->avgR, baseline: $baselineSummary->avgR, suffix: 'R', higherIsBetter: true),
            $this->metricDelta(label: 'Profit factor', current: $currentSummary->profitFactor, baseline: $baselineSummary->profitFactor, suffix: '', higherIsBetter: true),
            $this->metricDelta(label: 'Expectancy', current: $currentSummary->expectancy, baseline: $baselineSummary->expectancy, suffix: '', higherIsBetter: true),
            $this->metricDelta(label: 'Trades', current: $currentSummary->totalTrades, baseline: $baselineSummary->totalTrades, suffix: '', higherIsBetter: false),
            $this->metricDelta(label: 'Max drawdown', current: $currentSummary->maxDrawdownPercent, baseline: $baselineSummary->maxDrawdownPercent, suffix: '%', higherIsBetter: false),
        ];

        return new BaselineComparison(
            current: $currentSummary,
            baseline: $baselineSummary,
            currentFrom: $currentFrom,
            currentTo: $currentTo,
            baselineFrom: $baselineFrom,
            baselineTo: $baselineTo,
            baselineDays: max(1, (int) ((strtotime($baselineTo . ' UTC') - strtotime($baselineFrom . ' UTC')) / 86400)),
            metrics: $metrics,
            lowSample: $currentSummary->totalTrades < 20 || $baselineSummary->totalTrades < 20,
        );
    }

    /**
     * Build the MFE-versus-realized exit efficiency report.
     *
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    public function exitEfficiency(Collection $trades): ExitEfficiencyReport
    {
        $points = [];
        $captureSum = 0;
        $leftSum = 0;
        $earlyExits = 0;

        foreach ($trades as $trade) {

            if (
                $trade->mfe_price === null ||
                $trade->initial_stop_loss === null ||
                $trade->r_multiple === null
            ) {
                continue;
            }

            $mfeR = $this->excursionCalculator->calculate(
                direction: $trade->direction,
                entryPrice: $trade->entry_price,
                initialStopLoss: $trade->initial_stop_loss,
                price: $trade->mfe_price,
            );

            if (!greaterThan($mfeR, 0)) {
                continue;
            }

            $realizedR = $trade->r_multiple;
            $capture = Numbers::calculated(divide(multiply($realizedR, 100), $mfeR));

            if (greaterThanOrEqual($mfeR, 1) && lessThan($realizedR, 1)) {
                $earlyExits++;
            }

            $captureSum = sum($captureSum, $capture);
            $leftSum = sum($leftSum, subtract($mfeR, $realizedR));

            $points[] = new ExitEfficiencyPoint(
                tradeId: $trade->id,
                label: $trade->label(),
                mfeR: $mfeR,
                realizedR: $realizedR,
                capturePercent: $capture,
            );
        }

        $count = count($points);

        return new ExitEfficiencyReport(
            points: $points,
            total: $count,
            earlyExits: $earlyExits,
            averageCapturePercent: $count > 0 ? Numbers::calculated(divide($captureSum, $count)) : null,
            totalLeftR: $count > 0 ? Numbers::calculated($leftSum) : null,
        );
    }

    /**
     * Measure how much of the net result depends on the largest winners.
     *
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    public function concentration(Collection $trades): ConcentrationReport
    {
        $sorted = $trades->all();
        usort(
            array: $sorted,
            callback: static fn(Trade $left, Trade $right): int => ($right->net_pnl ?? '0') <=> ($left->net_pnl ?? '0'),
        );

        $net = '0';
        $grossProfit = '0';
        $topWinners = [];
        $largestWinner = '0';

        foreach ($trades as $trade) {

            $net = sum($net, ($trade->net_pnl ?? '0'));

            if ($trade->isWin()) {
                $grossProfit = sum($grossProfit, ($trade->net_pnl ?? '0'));
                $topWinners[] = ($trade->net_pnl ?? '0');
            }
        }

        usort(
            array: $topWinners,
            callback: static fn(string $left, string $right): int => $right <=> $left,
        );

        $largestWinner = $topWinners[0] ?? '0';
        $top1 = $this->sumTop(values: $topWinners, count: 1);
        $top3 = $this->sumTop(values: $topWinners, count: 3);
        $top5 = $this->sumTop(values: $topWinners, count: 5);
        $topFivePercentCount = max(1, (int) ceil(count($trades) * 0.05));
        $topFivePercent = $this->sumTop(values: $topWinners, count: $topFivePercentCount);

        return new ConcentrationReport(
            totalTrades: count($trades),
            netPnl: $net,
            netWithoutTop1: subtract($net, $top1),
            netWithoutTop3: subtract($net, $top3),
            netWithoutTop5: subtract($net, $top5),
            largestWinner: $largestWinner,
            largestWinnerShare: greaterThan($grossProfit, 0) ? Numbers::calculated(divide(multiply($largestWinner, 100), $grossProfit)) : null,
            topFivePercentShare: greaterThan($grossProfit, 0) ? Numbers::calculated(divide(multiply($topFivePercent, 100), $grossProfit)) : null,
            tradesFor50Percent: $this->tradesToReach(trades: $sorted, targetShare: 50),
            tradesFor80Percent: $this->tradesToReach(trades: $sorted, targetShare: 80),
        );
    }

    /**
     * @param  list<string>  $values
     */
    private function sumTop(array $values, int $count): string
    {
        $sum = '0';

        foreach (array_slice($values, 0, $count) as $value) {
            $sum = sum($sum, $value);
        }

        return $sum;
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    private function tradesToReach(array $trades, int $targetShare): int|null
    {
        $grossProfit = '0';

        foreach ($trades as $trade) {
            if ($trade->isWin()) {
                $grossProfit = sum($grossProfit, ($trade->net_pnl ?? '0'));
            }
        }

        if (!greaterThan($grossProfit, 0)) {
            return null;
        }

        $target = divide(multiply($grossProfit, (string) $targetShare), 100);
        $cumulative = '0';

        foreach ($trades as $index => $trade) {
            if (!$trade->isWin()) {
                continue;
            }

            $cumulative = sum($cumulative, ($trade->net_pnl ?? '0'));

            if (greaterThanOrEqual($cumulative, $target)) {
                return $index + 1;
            }
        }

        return null;
    }

    private function metricDelta(
        string $label,
        string|int|null $current,
        string|int|null $baseline,
        string $suffix,
        bool $higherIsBetter,
    ): MetricDelta {

        $currentValue = $current === null ? null : $current;
        $baselineValue = $baseline === null ? null : $baseline;
        $delta = null;

        if ($currentValue !== null && $baselineValue !== null && !isZero($baselineValue)) {

            $delta = Numbers::calculated(divide(
                multiply(subtract($currentValue, $baselineValue), 100),
                $this->absolute($baselineValue),
            ));
        }

        return new MetricDelta(
            label: $label,
            current: $currentValue === null ? '—' : $this->format($currentValue) . $suffix,
            baseline: $baselineValue === null ? '—' : $this->format($baselineValue) . $suffix,
            deltaPercent: $delta,
            higherIsBetter: $higherIsBetter,
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function emotionBreakdown(Collection $trades, TradeEmotionPhase $phase): array
    {
        $groups = [];

        foreach ($trades as $trade) {
            $emotions = $phase === TradeEmotionPhase::After ? $trade->emotionsAfter : $trade->emotionsBefore;

            if ($emotions->isEmpty()) {
                $groups['Not recorded']['label'] = 'Not recorded';
                $groups['Not recorded']['rows'][] = $trade;

                continue;
            }

            foreach ($emotions as $emotion) {
                $groups[$emotion->name]['label'] = $emotion->name;
                $groups[$emotion->name]['emoji'] = $emotion->emoji;
                $groups[$emotion->name]['rows'][] = $trade;
            }
        }

        $result = [];

        foreach ($groups as $key => $group) {
            $result[] = $this->breakdownRow(
                key: (string) $key,
                label: (string) $group['label'],
                trades: $group['rows'],
                emoji: $group['emoji'] ?? null,
            );
        }

        usort(
            array: $result,
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl <=> $left->netPnl,
        );

        return $result;
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function riskBreakdown(Collection $trades): array
    {
        $order = [
            '0.25'  => 1,
            '0.50'  => 2,
            '0.75'  => 3,
            '1.00'  => 4,
            '1.50'  => 5,
            '2.00'  => 6,
            'above' => 7,
            'none'  => 8,
        ];
        $groups = [];

        foreach ($trades as $trade) {
            $risk = $trade->risk_percent;

            $key = match (true) {
                $risk === null                 => 'none',
                lessThanOrEqual($risk, '0.25') => '0.25',
                lessThanOrEqual($risk, '0.50') => '0.50',
                lessThanOrEqual($risk, '0.75') => '0.75',
                lessThanOrEqual($risk, '1.00') => '1.00',
                lessThanOrEqual($risk, '1.50') => '1.50',
                lessThanOrEqual($risk, '2.00') => '2.00',
                default                        => 'above',
            };

            $groups[$key][] = $trade;
        }

        $labels = [
            '0.25'  => '≤ 0.25%',
            '0.50'  => '0.25–0.50%',
            '0.75'  => '0.50–0.75%',
            '1.00'  => '0.75–1.00%',
            '1.50'  => '1.00–1.50%',
            '2.00'  => '1.50–2.00%',
            'above' => '> 2.00%',
            'none'  => 'No risk data',
        ];

        $result = [];

        foreach ($groups as $key => $group) {
            $result[] = $this->breakdownRow(key: $key, label: $labels[$key], trades: $group);
        }

        usort(
            array: $result,
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => ($order[$left->key] ?? 99) <=> ($order[$right->key] ?? 99),
        );

        return $result;
    }

    /**
     * Bucket trades by realized R multiple.
     *
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<DistributionBucket>
     */
    public function rDistribution(Collection $trades): array
    {
        $labels = ['< -2R', '-2 to -1R', '-1 to 0R', '0 to 1R', '1 to 2R', '2 to 3R', '> 3R'];
        $counts = array_fill_keys(array_keys($labels), 0);

        foreach ($trades as $trade) {
            $r = $trade->r_multiple;

            if ($r === null) {
                continue;
            }

            $index = match (true) {
                lessThan($r, -2) => 0,
                lessThan($r, -1) => 1,
                lessThan($r, 0)  => 2,
                lessThan($r, 1)  => 3,
                lessThan($r, 2)  => 4,
                lessThan($r, 3)  => 5,
                default          => 6,
            };

            $counts[$index]++;
        }

        $buckets = [];

        foreach ($labels as $index => $label) {
            $buckets[] = new DistributionBucket(label: $label, count: $counts[$index]);
        }

        return $buckets;
    }

    /**
     * Group rows by one dimension and compute comparable stats.
     *
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @param  callable(Trade): string  $key
     * @param  callable(Trade): string  $label
     * @return list<BreakdownRow>
     */
    public function breakdown(Collection $trades, callable $key, callable $label): array
    {
        $groups = [];

        foreach ($trades as $trade) {
            $groupKey = $key($trade);
            $groups[$groupKey]['label'] = $label($trade);
            $groups[$groupKey]['rows'][] = $trade;
        }

        $result = [];

        foreach ($groups as $groupKey => $group) {
            $result[] = $this->breakdownRow(
                key: (string) $groupKey,
                label: (string) $group['label'],
                trades: $group['rows'],
            );
        }

        usort(
            array: $result,
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl <=> $left->netPnl,
        );

        return $result;
    }

    /**
     * Group trades by tag; a trade can contribute to more than one tag.
     *
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function tagBreakdown(Collection $trades): array
    {
        $groups = [];

        foreach ($trades as $trade) {
            if ($trade->tags->isEmpty()) {
                $groups['Untagged']['label'] = 'Untagged';
                $groups['Untagged']['rows'][] = $trade;

                continue;
            }

            foreach ($trade->tags as $tag) {
                $groups[$tag->name]['label'] = $tag->name;
                $groups[$tag->name]['color'] = $tag->color;
                $groups[$tag->name]['rows'][] = $trade;
            }
        }

        $result = [];

        foreach ($groups as $key => $group) {
            $result[] = $this->breakdownRow(
                key: (string) $key,
                label: (string) $group['label'],
                trades: $group['rows'],
                color: $group['color'] ?? null,
            );
        }

        usort(
            array: $result,
            callback: static fn(BreakdownRow $left, BreakdownRow $right): int => $right->netPnl <=> $left->netPnl,
        );

        return $result;
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function symbolBreakdown(Collection $trades): array
    {
        return $this->breakdown(
            trades: $trades,
            key: static fn(Trade $trade): string => ($trade->symbol?->name ?? '—'),
            label: static fn(Trade $trade): string => ($trade->symbol?->name ?? '—'),
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function directionBreakdown(Collection $trades): array
    {
        return $this->breakdown(
            trades: $trades,
            key: static fn(Trade $trade): string => $trade->direction->value,
            label: static fn(Trade $trade): string => $trade->direction->label(),
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function orderTypeBreakdown(Collection $trades): array
    {
        return $this->breakdown(
            trades: $trades,
            key: static fn(Trade $trade): string => $trade->order_type->value,
            label: static fn(Trade $trade): string => $trade->order_type->label(),
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function weekdayBreakdown(Collection $trades): array
    {
        $timezone = app(TimezoneContext::class)->get();

        return $this->breakdown(
            trades: $trades,
            key: static fn(Trade $trade): string => dateConvert($trade->closed_at, 'D', 'UTC', $timezone),
            label: static fn(Trade $trade): string => dateConvert($trade->closed_at, 'l', 'UTC', $timezone),
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     * @return list<BreakdownRow>
     */
    public function hourBreakdown(Collection $trades): array
    {
        $timezone = app(TimezoneContext::class)->get();

        return $this->breakdown(
            trades: $trades,
            key: static fn(Trade $trade): string => dateConvert($trade->closed_at, 'H:00', 'UTC', $timezone),
            label: static fn(Trade $trade): string => dateConvert($trade->closed_at, 'H:00', 'UTC', $timezone),
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    public function advancedMetrics(Collection $trades): AdvancedMetrics
    {
        return $this->advancedMetricsCalculator->calculate(trades: $trades);
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    public function monteCarlo(Collection $trades): MonteCarloReport
    {
        return $this->monteCarloSimulator->simulate(trades: $trades);
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    private function breakdownRow(
        string $key,
        string $label,
        array|Collection $trades,
        string|null $emoji = null,
        string|null $color = null,
    ): BreakdownRow {
        $count = count($trades);
        $wins = 0;
        $net = '0';
        $rSum = '0';
        $rCount = 0;
        $grossProfit = '0';
        $grossLoss = '0';

        foreach ($trades as $trade) {
            $net = sum($net, ($trade->net_pnl ?? '0'));

            if ($trade->isWin()) {
                $wins++;
                $grossProfit = sum($grossProfit, ($trade->net_pnl ?? '0'));
            } elseif ($trade->isLoss()) {
                $grossLoss = sum($grossLoss, $this->absolute(($trade->net_pnl ?? '0')));
            }

            if ($trade->r_multiple !== null) {
                $rSum = sum($rSum, $trade->r_multiple);
                $rCount++;
            }
        }

        return new BreakdownRow(
            key: $key,
            label: $label,
            count: $count,
            wins: $wins,
            netPnl: $net,
            avgR: $rCount > 0 ? Numbers::calculated(divide($rSum, (string) $rCount)) : null,
            winRate: $count > 0 ? Numbers::calculated(divide(multiply((string) $wins, 100), (string) $count)) : null,
            profitFactor: greaterThan($grossLoss, 0) ? Numbers::calculated(divide($grossProfit, $grossLoss)) : null,
            emoji: $emoji,
            color: $color,
        );
    }

    /**
     * Summarize commission and swap costs across the filtered trades.
     *
     * @param  Collection<int, Trade>  $trades
     */
    public function costs(Collection $trades): CostReport
    {
        $totalCommission = '0';
        $totalSwap = '0';
        $swapPaid = '0';
        $swapCredit = '0';
        $grossProfit = '0';
        $tradesWithCosts = 0;
        $groups = [];

        foreach ($trades as $trade) {
            $commission = $trade->commission ?? '0';
            $swap = $trade->swap ?? '0';
            $gross = $trade->gross_pnl ?? '0';
            $positiveGross = greaterThan($gross, 0) ? $gross : '0';

            $totalCommission = sum($totalCommission, $commission);
            $totalSwap = sum($totalSwap, $swap);
            $grossProfit = sum($grossProfit, $positiveGross);

            if (lessThan($swap, 0)) {
                $swapPaid = sum($swapPaid, multiply($swap, '-1'));
            } elseif (greaterThan($swap, 0)) {
                $swapCredit = sum($swapCredit, $swap);
            }

            if (greaterThan($commission, 0) || notEqual($swap, 0)) {
                $tradesWithCosts++;
            }

            $symbol = $trade->symbol?->name ?? '—';

            $groups[$symbol]['label'] = $symbol;
            $groups[$symbol]['count'] = ($groups[$symbol]['count'] ?? 0) + 1;
            $groups[$symbol]['commission'] = sum($groups[$symbol]['commission'] ?? '0', $commission);
            $groups[$symbol]['swap'] = sum($groups[$symbol]['swap'] ?? '0', $swap);
            $groups[$symbol]['grossProfit'] = sum($groups[$symbol]['grossProfit'] ?? '0', $positiveGross);
        }

        $swapNetCost = subtract($swapPaid, $swapCredit);
        $totalCost = subtract($totalCommission, $totalSwap);
        $totalTrades = count($trades);

        $rows = [];

        foreach ($groups as $group) {
            $rowCost = subtract($group['commission'], $group['swap']);

            $rows[] = new CostBreakdownRow(
                label: $group['label'],
                count: $group['count'],
                commission: $group['commission'],
                swap: $group['swap'],
                totalCost: $rowCost,
                costPercentOfGrossProfit: greaterThan($group['grossProfit'], 0)
                    ? Numbers::calculated(divide(multiply($rowCost, 100), $group['grossProfit']))
                    : null,
            );
        }

        usort(
            array: $rows,
            callback: static fn(CostBreakdownRow $left, CostBreakdownRow $right): int => $right->totalCost <=> $left->totalCost,
        );

        return new CostReport(
            totalCommission: $totalCommission,
            totalSwap: $totalSwap,
            swapPaid: $swapPaid,
            swapCredit: $swapCredit,
            totalCost: $totalCost,
            costPercentOfGrossProfit: greaterThan($grossProfit, 0) ? Numbers::calculated(divide(multiply($totalCost, 100), $grossProfit)) : null,
            commissionPercentOfGrossProfit: greaterThan($grossProfit, 0) ? Numbers::calculated(divide(multiply($totalCommission, 100), $grossProfit)) : null,
            swapPercentOfGrossProfit: greaterThan($grossProfit, 0) ? Numbers::calculated(divide(multiply($swapNetCost, 100), $grossProfit)) : null,
            commissionSharePercent: greaterThan($totalCost, 0) ? Numbers::calculated(divide(multiply($totalCommission, 100), $totalCost)) : null,
            swapSharePercent: greaterThan($totalCost, 0) ? Numbers::calculated(divide(multiply($swapNetCost, 100), $totalCost)) : null,
            avgCostPerTrade: $totalTrades > 0 ? divide($totalCost, (string) $totalTrades) : null,
            tradesWithCosts: $tradesWithCosts,
            totalTrades: $totalTrades,
            rows: $rows,
        );
    }

    /**
     * Compare outcomes with and without each management behavior.
     *
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    public function management(Collection $trades): ManagementSummary
    {
        $stopMoved = [];
        $stopNotMoved = [];
        $riskFree = [];
        $notRiskFree = [];
        $partials = [];
        $noPartials = [];

        foreach ($trades as $trade) {

            if ((int) $trade->stop_loss_adjustments_count > 0) {
                $stopMoved[] = $trade;
            } else {
                $stopNotMoved[] = $trade;
            }

            if ($trade->became_risk_free_at !== null) {
                $riskFree[] = $trade;
            } else {
                $notRiskFree[] = $trade;
            }

            if ((int) $trade->exits_count > 1) {
                $partials[] = $trade;
            } else {
                $noPartials[] = $trade;
            }
        }

        return new ManagementSummary(
            stopMoved: $this->behavior(label: 'Moved stop', trades: $stopMoved),
            stopNotMoved: $this->behavior(label: 'Left stop alone', trades: $stopNotMoved),
            riskFree: $this->behavior(label: 'Went risk-free', trades: $riskFree),
            notRiskFree: $this->behavior(label: 'Never risk-free', trades: $notRiskFree),
            partialExits: $this->behavior(label: 'Took partials', trades: $partials),
            noPartialExits: $this->behavior(label: 'No partials', trades: $noPartials),
            totalTrades: count($trades),
        );
    }

    /**
     * @param  Collection<int, Trade>|array<int, Trade>  $trades
     */
    private function behavior(string $label, array|Collection $trades): BehaviorComparison
    {
        $count = count($trades);
        $net = 0;
        $rSum = 0;
        $rCount = 0;
        $wins = 0;

        foreach ($trades as $trade) {

            $net = sum($net, ($trade->net_pnl ?? '0'));

            if ($trade->isWin()) {
                $wins++;
            }

            if ($trade->r_multiple !== null) {
                $rSum = sum($rSum, $trade->r_multiple);
                $rCount++;
            }
        }

        return new BehaviorComparison(
            label: $label,
            count: $count,
            netPnl: $net,
            avgR: $rCount > 0 ? Numbers::calculated(divide($rSum, $rCount)) : null,
            winRate: $count > 0 ? Numbers::calculated(divide(multiply($wins, 100), $count)) : '0',
        );
    }

    /**
     * Return the absolute value of a numeric string.
     */
    private function absolute(string $value): string
    {
        return lessThan($value, 0) ? multiply($value, '-1') : $value;
    }

    /**
     * Format a numeric string for metric display.
     */
    private function format(string $value): string
    {
        return numberFormat($value);
    }
}
