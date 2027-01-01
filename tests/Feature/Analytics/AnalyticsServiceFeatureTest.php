<?php

namespace Tests\Feature\Analytics;

use App\Domain\Data\ReportFilter;
use App\Enums\AdjustmentType;
use App\Enums\Direction;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Emotion;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use App\Models\User;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\MetricStandards;
use App\Support\Accounts\SelectedAccount;
use Livewire\Livewire;

function analyticsFixture(): array
{
    $account = Account::factory()->create(['balance' => '10000']);
    $symbol = Symbol::factory()->gold()->create();
    $tag = Tag::factory()->create(['name' => 'A+ setup']);

    $win = Trade::factory()->create([
        'account_id'         => $account->id,
        'symbol_id'          => $symbol->id,
        'direction'          => Direction::Buy,
        'status'             => TradeStatus::Closed,
        'opened_at'          => '2026-12-01 09:00:00',
        'closed_at'          => '2026-12-01 10:00:00',
        'entry_price'        => '4020',
        'initial_stop_loss'  => '4010',
        'lot_size'           => '0.05',
        'gross_pnl'          => '100',
        'net_pnl'            => '100',
        'r_multiple'         => '2',
        'average_exit_price' => '4040',
        'exited_lots'        => '0.05',
    ]);
    $win->tags()->attach($tag);
    $win->adjustments()->create([
        'type'        => AdjustmentType::StopLossMoved,
        'occurred_at' => '2026-12-01 09:30:00',
        'from_price'  => '4010',
        'to_price'    => '4020',
    ]);
    $win->exits()->create(['exited_at' => '2026-12-01 09:45:00', 'price' => '4030', 'lot_size' => '0.02']);
    $win->exits()->create(['exited_at' => '2026-12-01 10:00:00', 'price' => '4040', 'lot_size' => '0.03']);

    $loss = Trade::factory()->create([
        'account_id'         => $account->id,
        'symbol_id'          => $symbol->id,
        'direction'          => Direction::Sell,
        'status'             => TradeStatus::Closed,
        'opened_at'          => '2026-12-02 09:00:00',
        'closed_at'          => '2026-12-02 10:00:00',
        'entry_price'        => '4020',
        'initial_stop_loss'  => '4030',
        'lot_size'           => '0.05',
        'gross_pnl'          => '-50',
        'net_pnl'            => '-50',
        'r_multiple'         => '-1',
        'average_exit_price' => '4030',
        'exited_lots'        => '0.05',
    ]);
    $loss->exits()->create(['exited_at' => '2026-12-02 10:00:00', 'price' => '4030', 'lot_size' => '0.05']);

    $flat = Trade::factory()->create([
        'account_id'         => $account->id,
        'symbol_id'          => $symbol->id,
        'direction'          => Direction::Buy,
        'status'             => TradeStatus::Closed,
        'opened_at'          => '2026-12-03 09:00:00',
        'closed_at'          => '2026-12-03 10:00:00',
        'entry_price'        => '4020',
        'initial_stop_loss'  => '4010',
        'lot_size'           => '0.05',
        'gross_pnl'          => '0',
        'net_pnl'            => '0',
        'r_multiple'         => '0',
        'average_exit_price' => '4020',
        'exited_lots'        => '0.05',
    ]);
    $flat->exits()->create(['exited_at' => '2026-12-03 10:00:00', 'price' => '4020', 'lot_size' => '0.05']);

    return ['account' => $account, 'symbol' => $symbol, 'tag' => $tag, 'win' => $win, 'loss' => $loss];
}

describe('Analytics service', function (): void {

    it('it aggregates the performance summary from closed trades', function (): void {
        ['account' => $account, 'tag' => $tag] = analyticsFixture();

        $report = app(AnalyticsService::class)->build(filter: new ReportFilter(accountId: $account->id));
        $summary = $report->summary;

        expect($summary->totalTrades)->toBe(3)
            ->and($summary->wins)->toBe(1)
            ->and($summary->losses)->toBe(1)
            ->and($summary->breakevens)->toBe(1)
            ->and($summary->netPnl)->toBe('50')
            ->and($summary->grossProfit)->toBe('100')
            ->and($summary->grossLoss)->toBe('50')
            ->and($summary->profitFactor)->toBe('2')
            ->and(numberFormat(roundClose($summary->winRate, 2)))->toBe('33.33')
            ->and(number(roundClose((string) $summary->avgR, 4)))->toBe('0.3333')
            ->and($summary->startingBalance)->toBe('10000')
            ->and($summary->endingBalance)->toBe('10050')
            ->and($summary->maxDrawdown)->toBe('50')
            ->and($summary->movedStopCount)->toBe(1)
            ->and($summary->partialExitCount)->toBe(1)
            ->and($summary->maxWinStreak)->toBe(1)
            ->and($summary->maxLossStreak)->toBe(1);

        expect($report->equityCurve)->toHaveCount(4)
            ->and($report->equityCurve[0]->label)->toBe('Start')
            ->and($report->equityCurve[3]->equity)->toBe('10050');

        $tagBreakdown = collect($report->breakdowns['tag'])->firstWhere('key', 'A+ setup');
        expect($tagBreakdown?->count)->toBe(1)
            ->and($tagBreakdown?->netPnl)->toBe('100');

        $symbolBreakdown = collect($report->breakdowns['symbol'])->firstWhere('key', 'XAUUSD');
        expect($symbolBreakdown)->not->toBeNull();

        expect($report->management->stopMoved->count)->toBe(1)
            ->and($report->management->stopNotMoved->count)->toBe(2)
            ->and($report->management->partialExits->count)->toBe(1);

        expect(collect($report->rDistribution)->firstWhere('label', '2 to 3R')?->count)->toBe(1);
    });

    it('it filters reports by account, tag and closed date', function (): void {
        ['account' => $account, 'tag' => $tag] = analyticsFixture();
        $otherAccount = Account::factory()->create(['balance' => '5000']);

        app(SelectedAccount::class)->set($account);

        $tagReport = app(AnalyticsService::class)->build(filter: new ReportFilter(accountId: $account->id, tagId: $tag->id));
        expect($tagReport->summary->totalTrades)->toBe(1);

        app(SelectedAccount::class)->set($otherAccount);

        $emptyReport = app(AnalyticsService::class)->build(filter: new ReportFilter(accountId: $otherAccount->id));
        expect($emptyReport->summary->totalTrades)->toBe(0)
            ->and($emptyReport->summary->startingBalance)->toBe('5000');

        app(SelectedAccount::class)->set($account);

        $dateReport = app(AnalyticsService::class)->build(filter: new ReportFilter(
            accountId: $account->id,
            fromUtc: '2026-12-02 00:00:00',
            toUtc: '2026-12-03 00:00:00',
        ));
        expect($dateReport->summary->totalTrades)->toBe(1)
            ->and($dateReport->summary->netPnl)->toBe('-50');
    });

    it('the analytics page renders a filtered report', function (): void {
        $user = User::factory()->create();
        analyticsFixture();

        Livewire::withoutLazyLoading();

        $this->actingAs($user)
            ->get('/analytics?baseline=30')
            ->assertOk()
            ->assertSee('Analytics')
            ->assertSee('The result curve')
            ->assertSee('Against baseline')
            ->assertSee('XAUUSD');
    });

    it('it exposes risk bands, emotions, exit efficiency, concentration and advanced metrics', function (): void {
        $account = Account::factory()->create(['balance' => '10000']);
        $symbol = Symbol::factory()->gold()->create();
        $fomo = Emotion::query()->create(['name' => 'fomo']);
        $relieved = Emotion::query()->create(['name' => 'relieved']);

        foreach (range(1, 6) as $index) {
            $trade = Trade::factory()->create([
                'account_id'          => $account->id,
                'symbol_id'           => $symbol->id,
                'status'              => TradeStatus::Closed,
                'opened_at'           => '2026-12-0' . $index . ' 09:00:00',
                'closed_at'           => '2026-12-0' . $index . ' 10:00:00',
                'entry_price'         => '4020',
                'initial_stop_loss'   => '4010',
                'initial_take_profit' => '4040',
                'lot_size'            => '0.05',
                'risk_percent'        => $index <= 3 ? '0.50000' : '0.25000',
                'planned_rr'          => $index <= 3 ? '2' : '1',
                'gross_pnl'           => $index <= 3 ? '100' : '-50',
                'net_pnl'             => $index <= 3 ? '100' : '-50',
                'r_multiple'          => $index <= 3 ? '2' : '-1',
                'mae_price'           => $index <= 3 ? '4012' : '4010',
                'mfe_price'           => $index <= 3 ? '4060' : '4030',
                'exited_lots'         => '0.05',
            ]);

            $trade->emotions()->attach($fomo->id, ['phase' => 'before']);
            $trade->emotions()->attach($relieved->id, ['phase' => 'after']);
        }

        $report = app(AnalyticsService::class)->build(
            filter: new ReportFilter(accountId: $account->id),
        );

        expect($report->exitEfficiency->total)->toBe(6)
            ->and($report->exitEfficiency->points)->toHaveCount(6)
            ->and($report->concentration->netWithoutTop1)->toBe('50')
            ->and($report->advanced->standardDeviationR)->not->toBeNull()
            ->and($report->advanced->rrrBuckets)->not->toBeEmpty()
            ->and($report->monteCarlo->hasData())->toBeTrue()
            ->and($report->monteCarlo->bands)->not->toBeEmpty()
            ->and(collect($report->breakdowns['risk'])->firstWhere('key', '0.50'))->not->toBeNull()
            ->and(collect($report->breakdowns['emotion_before'])->firstWhere('key', 'fomo'))->not->toBeNull()
            ->and(collect($report->breakdowns['emotion_after'])->firstWhere('key', 'relieved'))->not->toBeNull();
    });

    it('summarizes commission and swap costs', function (): void {
        $account = Account::factory()->create(['balance' => '10000']);
        app(SelectedAccount::class)->set($account);
        $symbol = Symbol::factory()->gold()->create(['name' => 'XAUUSD']);

        Trade::factory()->closedWin()->create([
            'account_id' => $account->id,
            'symbol_id'  => $symbol->id,
            'commission' => '2.0000000000',
            'swap'       => '-1.0000000000',
            'gross_pnl'  => '100.0000000000',
        ]);

        Trade::factory()->closedWin()->create([
            'account_id' => $account->id,
            'symbol_id'  => $symbol->id,
            'commission' => '1.0000000000',
            'swap'       => '3.0000000000',
            'gross_pnl'  => '200.0000000000',
        ]);

        $analytics = app(AnalyticsService::class);
        $report = $analytics->costs(trades: $analytics->trades(filter: new ReportFilter(accountId: $account->id)));

        expect($report->totalCommission)->toBe('3')
            ->and($report->totalSwap)->toBe('2')
            ->and($report->swapPaid)->toBe('1')
            ->and($report->swapCredit)->toBe('3')
            ->and($report->totalCost)->toBe('1')
            ->and($report->tradesWithCosts)->toBe(2)
            ->and($report->totalTrades)->toBe(2)
            ->and($report->rows)->toHaveCount(1)
            ->and($report->rows[0]->label)->toBe('XAUUSD');
    });

    it('grades headline metrics against trading standards', function (): void {
        ['account' => $account] = analyticsFixture();
        app(SelectedAccount::class)->set($account);

        $report = app(AnalyticsService::class)->build(
            filter: new ReportFilter(accountId: $account->id),
        );

        $standards = collect(app(MetricStandards::class)->evaluate(summary: $report->summary))
            ->keyBy(static fn($assessment): string => $assessment->standard->label);

        expect($standards->keys()->all())->toContain('Profit factor', 'Win rate', 'Average R', 'Payoff ratio', 'Max drawdown')
            ->and($standards['Win rate']->health->value)->toBe('bad')
            ->and($standards['Profit factor']->health->value)->toBe('good')
            ->and($standards['Max drawdown']->health->value)->toBe('good');
    });

    it('it compares the selected period with the preceding baseline period', function (): void {
        $account = Account::factory()->create(['balance' => '10000']);
        $symbol = Symbol::factory()->gold()->create();

        Trade::factory()->closedWin()->create([
            'account_id' => $account->id,
            'symbol_id'  => $symbol->id,
            'closed_at'  => '2026-12-09 10:00:00',
        ]);
        Trade::factory()->closedLoss()->create([
            'account_id' => $account->id,
            'symbol_id'  => $symbol->id,
            'closed_at'  => '2026-12-02 10:00:00',
        ]);

        $comparison = app(AnalyticsService::class)->compare(
            filter: new ReportFilter(
                accountId: $account->id,
                fromUtc: '2026-12-05 00:00:00',
                toUtc: '2026-12-10 00:00:00',
            ),
            baselineDays: 30,
        );

        expect($comparison->current->totalTrades)->toBe(1)
            ->and($comparison->baseline->totalTrades)->toBe(1)
            ->and($comparison->metrics)->not->toBeEmpty()
            ->and($comparison->lowSample)->toBeTrue();
    });

    it('every analytics tab renders without errors', function (): void {
        analyticsFixture();
        $this->actingAs(User::factory()->create());

        $tabs = [
            ''            => 'Net P&L',
            'performance' => 'By risk band',
            'behavior'    => 'Management analysis',
            'timing'      => 'By weekday',
            'costs'       => 'Costs by symbol',
            'advanced'    => 'Monte Carlo',
        ];

        foreach ($tabs as $tab => $text) {
            Livewire::withoutLazyLoading();

            $this->get('/analytics' . ($tab === '' ? '' : '?tab=' . $tab))
                ->assertOk()
                ->assertSee($text);
        }
    });

    it('loads the first tab lazily with a placeholder', function (): void {
        app('livewire')->flushState();
        analyticsFixture();
        $this->actingAs(User::factory()->create());

        $this->get('/analytics')
            ->assertOk()
            ->assertSee('Loading report')
            ->assertDontSee('Against baseline');
    });
});
