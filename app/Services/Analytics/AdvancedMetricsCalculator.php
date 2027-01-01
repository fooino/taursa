<?php

namespace App\Services\Analytics;

use App\Domain\Data\AdvancedMetrics;
use App\Domain\Data\RrrBucket;
use App\Models\Trade;
use App\Enums\Direction;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Collection;
use Fooino\Core\Facades\Math;

final readonly class AdvancedMetricsCalculator
{
    /**
     * Compute risk-adjusted statistics and target/stop proximity from closed rows.
     *
     * @param  Collection<int, Trade>  $trades
     */
    public function calculate(Collection $trades): AdvancedMetrics
    {
        $rValues = [];

        foreach ($trades as $trade) {
            if ($trade->r_multiple !== null) {
                $rValues[] = $trade->r_multiple;
            }
        }

        [$standardDeviation, $sortino, $sharpe] = $this->rStatistics(values: $rValues);
        [$updraw, $drawdown] = $this->excursionPercentages(trades: $trades);

        return new AdvancedMetrics(
            standardDeviationR: $standardDeviation,
            sortinoRatio: $sortino,
            sharpeRatio: $sharpe,
            averageUpdrawPercent: $updraw,
            averageDrawdownPercent: $drawdown,
            rrrBuckets: $this->rrrBuckets(trades: $trades),
        );
    }

    /**
     * @param  list<string>  $values
     * @return array{0: string|null, 1: string|null, 2: string|null}
     */
    private function rStatistics(array $values): array
    {
        $count = count($values);

        if ($count < 2) {
            return [null, null, null];
        }

        $sum = '0';

        foreach ($values as $value) {
            $sum = sum($sum, $value);
        }

        $mean = divide($sum, (string) $count);
        $varianceSum = '0';
        $downsideSum = '0';

        foreach ($values as $value) {
            $deviation = subtract($value, $mean);
            $varianceSum = sum($varianceSum, multiply($deviation, $deviation));

            if (lessThan($value, 0)) {
                $downsideSum = sum($downsideSum, multiply($value, $value));
            }
        }

        $standardDeviationResult = Math::sqrt(divide($varianceSum, (string) $count));
        $downsideDeviationResult = Math::sqrt(divide($downsideSum, (string) $count));
        $standardDeviation = is_string($standardDeviationResult) ? $standardDeviationResult : '0';
        $downsideDeviation = is_string($downsideDeviationResult) ? $downsideDeviationResult : '0';

        return [
            Numbers::calculated($standardDeviation),
            greaterThan($downsideDeviation, 0) ? Numbers::calculated(divide($mean, $downsideDeviation)) : null,
            greaterThan($standardDeviation, 0) ? Numbers::calculated(divide($mean, $standardDeviation)) : null,
        ];
    }

    /**
     * @param  Collection<int, Trade>  $trades
     * @return array{0: string|null, 1: string|null}
     */
    private function excursionPercentages(Collection $trades): array
    {
        $updrawSum = '0';
        $updrawCount = 0;
        $drawdownSum = '0';
        $drawdownCount = 0;

        foreach ($trades as $trade) {
            $riskDistance = $trade->initial_stop_loss === null
                ? null
                : $this->absolute(subtract($trade->entry_price, $trade->initial_stop_loss));

            if ($riskDistance !== null && !isZero($riskDistance) && $trade->mae_price !== null) {
                $adverseMove = $trade->direction === Direction::Sell
                    ? subtract($trade->mae_price, $trade->entry_price)
                    : subtract($trade->entry_price, $trade->mae_price);

                if (lessThan($adverseMove, 0)) {
                    $adverseMove = '0';
                }

                $drawdownSum = sum($drawdownSum, divide(multiply($adverseMove, 100), $riskDistance));
                $drawdownCount++;
            }

            $targetDistance = $trade->initial_take_profit === null
                ? null
                : $this->absolute(subtract($trade->initial_take_profit, $trade->entry_price));

            if ($targetDistance !== null && !isZero($targetDistance) && $trade->mfe_price !== null) {
                $favorableMove = $trade->direction === Direction::Sell
                    ? subtract($trade->entry_price, $trade->mfe_price)
                    : subtract($trade->mfe_price, $trade->entry_price);

                if (lessThan($favorableMove, 0)) {
                    $favorableMove = '0';
                }

                $updrawSum = sum($updrawSum, divide(multiply($favorableMove, 100), $targetDistance));
                $updrawCount++;
            }
        }

        return [
            $updrawCount > 0 ? Numbers::calculated(divide($updrawSum, (string) $updrawCount)) : null,
            $drawdownCount > 0 ? Numbers::calculated(divide($drawdownSum, (string) $drawdownCount)) : null,
        ];
    }

    /**
     * @param  Collection<int, Trade>  $trades
     * @return list<RrrBucket>
     */
    private function rrrBuckets(Collection $trades): array
    {
        $definitions = [
            '< 1R'   => [null, '1'],
            '1–1.5R' => ['1', '1.5'],
            '1.5–2R' => ['1.5', '2'],
            '2–3R'   => ['2', '3'],
            '3R+'    => ['3', null],
        ];

        $groups = array_fill_keys(array_keys($definitions), []);

        foreach ($trades as $trade) {
            if ($trade->planned_rr === null || !greaterThan($trade->planned_rr, 0)) {
                continue;
            }

            foreach ($definitions as $label => [$minimum, $maximum]) {
                if (($minimum === null || greaterThanOrEqual($trade->planned_rr, $minimum))
                    && ($maximum === null || lessThan($trade->planned_rr, $maximum))) {
                    $groups[$label][] = $trade;
                    break;
                }
            }
        }

        $buckets = [];

        foreach ($groups as $label => $group) {
            if ($group === []) {
                continue;
            }

            $count = count($group);
            $wins = 0;
            $rrSum = '0';

            foreach ($group as $row) {
                $rrSum = sum($rrSum, $trade->planned_rr ?? '0');

                if ($trade->isWin()) {
                    $wins++;
                }
            }

            $averageRr = Numbers::calculated(divide($rrSum, (string) $count));
            $requiredWinRate = Numbers::calculated(divide(100, sum('1', $averageRr)));
            $actualWinRate = Numbers::calculated(divide(multiply((string) $wins, 100), (string) $count));

            $status = match (true) {
                greaterThanOrEqual($actualWinRate, sum($requiredWinRate, 5))      => 'green',
                greaterThanOrEqual($actualWinRate, subtract($requiredWinRate, 5)) => 'amber',
                default                                                           => 'red',
            };

            $buckets[] = new RrrBucket(
                label: $label,
                count: $count,
                averagePlannedRr: $averageRr,
                requiredWinRate: $requiredWinRate,
                actualWinRate: $actualWinRate,
                status: $status,
            );
        }

        return $buckets;
    }

    /**
     * Return the absolute value of a numeric string.
     */
    private function absolute(string $value): string
    {
        return lessThan($value, 0) ? multiply($value, '-1') : $value;
    }
}
