<?php

namespace App\Services\Analytics;

use App\Domain\Data\MetricAssessment;
use App\Domain\Data\MetricBand;
use App\Domain\Data\MetricStandard;
use App\Domain\Data\PerformanceSummary;
use App\Enums\MetricHealth;
use App\Support\Numbers;

final readonly class MetricStandards
{
    /**
     * Compare the headline metrics against common trading standards.
     *
     * @return list<MetricAssessment>
     */
    public function evaluate(PerformanceSummary $summary): array
    {
        $assessments = [];

        $profitFactor = $summary->profitFactor ?? 0;
        $assessments[] = $this->assess(
            standard: $this->profitFactorStandard(),
            value: $profitFactor,
            formatted: math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($profitFactor)
        );

        $winRate = $summary->winRate;
        $assessments[] = $this->assess(
            standard: $this->winRateStandard(),
            value: $winRate,
            formatted: math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($winRate) . '%',
            hint: $summary->wins . 'W · ' . $summary->losses . 'L · ' . $summary->breakevens . 'BE'
        );

        $averageR = $summary->avgR ?? 0;
        $assessments[] = $this->assess(
            standard: $this->averageRStandard(),
            value: $averageR,
            formatted: math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($averageR) . 'R',
            hint: 'Expectancy (avg result per trade) ' . $summary->currency . ' ' . math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($summary->expectancy)
        );

        $plannedRr = $summary->avgPlannedRr ?? 0;
        $realization = lessThanOrEqual($plannedRr, 0) ? 0 : multiply(divide($averageR, $plannedRr), 100);
        $assessments[] = $this->assess(
            standard: $this->realizationStandard(),
            value: $realization,
            formatted: math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($realization) . '%',
            hint: 'R multiple ' . math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($averageR) . 'R · Planned RR ' . math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($plannedRr) . 'R'
        );

        $payoff = $summary->payoffRatio ?? 0;
        $assessments[] = $this->assess(
            standard: $this->payoffRatioStandard(),
            value: $payoff,
            formatted: math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($payoff)
        );

        $drawdown = $summary->maxDrawdownPercent;
        $assessments[] = $this->assess(
            standard: $this->maxDrawdownStandard(),
            value: $drawdown,
            formatted: math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($drawdown) . '%',
            hint: $summary->currency . ' ' . math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($summary->maxDrawdown) . ' · Peak ' . $summary->currency . ' ' . math(precision: Numbers::PERCENT_DECIMALS)->numberFormat($summary->maxDrawdownPeak)
        );

        return $assessments;
    }

    /**
     * Build an assessment from a value and its standard.
     */
    private function assess(MetricStandard $standard, string|int|float $value, string $formatted, string|null $hint = null): MetricAssessment
    {
        return new MetricAssessment(
            standard: $standard,
            value: $formatted,
            health: $standard->healthFor(value: $value),
            score: $standard->scoreFor(value: $value),
            hint: $hint,
        );
    }

    private function profitFactorStandard(): MetricStandard
    {
        return new MetricStandard(
            label: 'Profit factor',
            title: 'For every 1 unit I lose, how much do I win back?',
            formula: 'Profit Factor = Gross Profit ÷ Gross Loss',
            target: 'Target > 2.00',
            bands: $this->ratioBands(ranges: ['< 1', '1 – 1.25', '1.25 – 1.5', '1.5 – 2', '> 2']),
            higherIsBetter: true,
            scoreCeiling: 2,
        );
    }

    private function winRateStandard(): MetricStandard
    {
        return new MetricStandard(
            label: 'Win rate',
            title: 'Out of all closed trades, how many ended in profit?',
            formula: 'Win Rate = Winning Trades ÷ Total Closed Trades × 100',
            target: 'Target > 60%',
            bands: [
                new MetricBand(health: MetricHealth::VeryBad, range: '< 30%', max: 30, maxInclusive: false),
                new MetricBand(health: MetricHealth::Bad, range: '30 – 40%', min: 30, max: 40, maxInclusive: false),
                new MetricBand(health: MetricHealth::Neutral, range: '40 – 50%', min: 40, max: 50, maxInclusive: false),
                new MetricBand(health: MetricHealth::Good, range: '50 – 60%', min: 50, max: 60),
                new MetricBand(health: MetricHealth::Perfect, range: '> 60%', min: 60, minInclusive: false),
            ],
            higherIsBetter: true,
            scoreCeiling: 60,
        );
    }

    private function averageRStandard(): MetricStandard
    {
        return new MetricStandard(
            label: 'Average R',
            title: 'On average, how much do I make or lose per trade compared with the risk I took?',
            formula: 'Average R = Total R-Multiples ÷ Closed Trades',
            target: 'Target > 2R',
            bands: [
                new MetricBand(health: MetricHealth::VeryBad, range: '< 1R', max: 1, maxInclusive: false),
                new MetricBand(health: MetricHealth::Bad, range: '1 – 1.2R', min: 1, max: 1.2, maxInclusive: false),
                new MetricBand(health: MetricHealth::Neutral, range: '1.2 – 1.5R', min: 1.2, max: 1.5, maxInclusive: false),
                new MetricBand(health: MetricHealth::Good, range: '1.5 – 2R', min: 1.5, max: 2),
                new MetricBand(health: MetricHealth::Perfect, range: '> 2R', min: 2, minInclusive: false),
            ],
            higherIsBetter: true,
            scoreCeiling: 2,
        );
    }

    private function realizationStandard(): MetricStandard
    {
        return new MetricStandard(
            label: 'R realization',
            title: 'Am I actually reaching the reward target I planned before taking the trade?',
            formula: 'R Realization = Average R ÷ Average Planned R:R × 100',
            target: 'Target > 85%',
            bands: [
                new MetricBand(health: MetricHealth::VeryBad, range: '< 25%', max: 25, maxInclusive: false),
                new MetricBand(health: MetricHealth::Bad, range: '25 – 50%', min: 25, max: 50, maxInclusive: false),
                new MetricBand(health: MetricHealth::Neutral, range: '50 – 70%', min: 50, max: 70, maxInclusive: false),
                new MetricBand(health: MetricHealth::Good, range: '70 – 85%', min: 70, max: 85),
                new MetricBand(health: MetricHealth::Perfect, range: '> 85%', min: 85, minInclusive: false),
            ],
            higherIsBetter: true,
            scoreCeiling: 85,
        );
    }

    private function payoffRatioStandard(): MetricStandard
    {
        return new MetricStandard(
            label: 'Payoff ratio',
            title: 'When I win, how much more do I profit, on average, compared to when I lose?',
            formula: 'Payoff Ratio = Average Profit of Winning Trades ÷ Average Loss of Losing Trades',
            target: 'Target > 2.00',
            bands: $this->ratioBands(ranges: ['< 1', '1 – 1.25', '1.25 – 1.5', '1.5 – 2', '> 2']),
            higherIsBetter: true,
            scoreCeiling: 2,
        );
    }

    private function maxDrawdownStandard(): MetricStandard
    {
        return new MetricStandard(
            label: 'Max drawdown',
            title: 'What was the worst drop from the highest point of my account?',
            formula: 'Max Drawdown % = Largest peak-to-trough decline ÷ Peak equity × 100',
            target: 'Target ≤ 2%',
            bands: [
                new MetricBand(health: MetricHealth::VeryBad, range: '> 10%', min: 10, minInclusive: false),
                new MetricBand(health: MetricHealth::Bad, range: '6 – 10%', min: 6, max: 10, minInclusive: false),
                new MetricBand(health: MetricHealth::Neutral, range: '2 – 6%', min: 2, max: 6, minInclusive: false),
                new MetricBand(health: MetricHealth::Good, range: '0 – 2%', min: 0, max: 2, minInclusive: false),
                new MetricBand(health: MetricHealth::Perfect, range: '0%', min: 0, max: 0),
            ],
            higherIsBetter: false,
            scoreCeiling: 10,
        );
    }

    /**
     * @param  array{0: string, 1: string, 2: string, 3: string, 4: string}  $ranges
     * @return list<MetricBand>
     */
    private function ratioBands(array $ranges): array
    {
        return [
            new MetricBand(health: MetricHealth::VeryBad, range: $ranges[0], max: 1, maxInclusive: false),
            new MetricBand(health: MetricHealth::Bad, range: $ranges[1], min: 1, max: 1.25, maxInclusive: false),
            new MetricBand(health: MetricHealth::Neutral, range: $ranges[2], min: 1.25, max: 1.5, maxInclusive: false),
            new MetricBand(health: MetricHealth::Good, range: $ranges[3], min: 1.5, max: 2),
            new MetricBand(health: MetricHealth::Perfect, range: $ranges[4], min: 2, minInclusive: false),
        ];
    }
}
