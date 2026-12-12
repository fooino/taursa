<?php

namespace Tests\Unit\Models;

use App\Enums\AdjustmentType;
use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeOutcome;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Company;
use App\Models\Emotion;
use App\Models\ImportBatch;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use App\Models\TradeAdjustment;
use App\Models\TradeAttachment;
use App\Models\TradeExit;
use App\Support\Timezone\TimezoneContext;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Trade model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $symbol = Symbol::factory()->gold()->create();

        $trade = Trade::factory()->create([
            'symbol_id'        => $symbol->id,
            'opened_at'        => '2026-11-29 10:37:00',
            'balance_at_entry' => '10000.0000000000',
        ])->fresh();

        expect($trade->account)->toBeInstanceOf(Account::class)
            ->and($trade->company)->toBeInstanceOf(Company::class)
            ->and($trade->symbol->is($symbol))->toBeTrue()
            ->and($trade->direction)->toBe(Direction::Buy)
            ->and($trade->order_type)->toBe(OrderType::Market)
            ->and($trade->status)->toBe(TradeStatus::Open)
            ->and($trade->source)->toBe(TradeSource::Manual)
            ->and($trade->opened_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:37:00')
            ->and($trade->closed_at)->toBeNull()
            ->and($trade->entry_price)->toBe('4020.0000000000')
            ->and($trade->initial_stop_loss)->toBe('4010.0000000000')
            ->and($trade->initial_take_profit)->toBe('4040.0000000000')
            ->and($trade->current_stop_loss)->toBe('4010.0000000000')
            ->and($trade->current_take_profit)->toBe('4040.0000000000')
            ->and($trade->lot_size)->toBe('0.0500000000')
            ->and($trade->risk_amount)->toBe('50.0000000000')
            ->and($trade->risk_percent)->toBe('0.50000')
            ->and($trade->balance_at_entry)->toBe('10000.0000000000')
            ->and($trade->gross_pnl)->toBeNull()
            ->and($trade->net_pnl)->toBeNull()
            ->and($trade->pnl_percent)->toBeNull()
            ->and($trade->planned_rr)->toBe('2.0000000000')
            ->and($trade->conversion_rate)->toBe('1.0000000000')
            ->and($trade->commission)->toBe('0.0000000000')
            ->and($trade->swap)->toBe('0.0000000000')
            ->and($trade->r_multiple)->toBeNull()
            ->and($trade->average_exit_price)->toBeNull()
            ->and($trade->exited_lots)->toBe('0.0000000000')
            ->and($trade->mae_price)->toBeNull()
            ->and($trade->mfe_price)->toBeNull()
            ->and($trade->became_risk_free_at)->toBeNull()
            ->and($trade->label())->toBe('XAUUSD · Buy');
    });

    it('formats the prettified values and handles missing ones', function (): void {

        $trade = Trade::factory()->create([
            'entry_price'         => '4020.5000000000',
            'initial_stop_loss'   => '4010.2500000000',
            'initial_take_profit' => '4040.7500000000',
            'current_stop_loss'   => '4012.0000000000',
            'current_take_profit' => '4045.0000000000',
            'risk_amount'         => '50.5000000000',
            'risk_percent'        => '0.50000',
            'balance_at_entry'    => '10000.0000000000',
            'gross_pnl'           => '100.5000000000',
            'net_pnl'             => '98.2500000000',
            'pnl_percent'         => '1.25000',
            'planned_rr'          => '2.5000000000',
            'commission'          => '2.5000000000',
            'swap'                => '-1.2500000000',
            'r_multiple'          => '1.9800000000',
            'average_exit_price'  => '4040.1000000000',
            'exited_lots'         => '0.0500000000',
            'mae_price'           => '4015.0000000000',
            'mfe_price'           => '4035.0000000000',
        ]);

        expect($trade->entry_price_prettified)->toBe('4,020.5')
            ->and($trade->initial_stop_loss_prettified)->toBe('4,010.25')
            ->and($trade->initial_take_profit_prettified)->toBe('4,040.75')
            ->and($trade->current_stop_loss_prettified)->toBe('4,012')
            ->and($trade->current_take_profit_prettified)->toBe('4,045')
            ->and($trade->lot_size_prettified)->toBe('0.05')
            ->and($trade->risk_amount_prettified)->toBe('50.5')
            ->and($trade->risk_percent_prettified)->toBe('0.5%')
            ->and($trade->balance_at_entry_prettified)->toBe('10,000')
            ->and($trade->gross_pnl_prettified)->toBe('100.5')
            ->and($trade->net_pnl_prettified)->toBe('98.25')
            ->and($trade->pnl_percent_prettified)->toBe('1.25%')
            ->and($trade->planned_rr_prettified)->toBe('2.5')
            ->and($trade->conversion_rate_prettified)->toBe('1')
            ->and($trade->commission_prettified)->toBe('2.5')
            ->and($trade->swap_prettified)->toBe('-1.25')
            ->and($trade->r_multiple_prettified)->toBe('1.98')
            ->and($trade->average_exit_price_prettified)->toBe('4,040.1')
            ->and($trade->exited_lots_prettified)->toBe('0.05')
            ->and($trade->mae_price_prettified)->toBe('4,015')
            ->and($trade->mfe_price_prettified)->toBe('4,035');

        $empty = Trade::factory()->create([
            'initial_stop_loss'   => null,
            'initial_take_profit' => null,
            'current_stop_loss'   => null,
            'current_take_profit' => null,
            'risk_amount'         => null,
            'risk_percent'        => null,
            'planned_rr'          => null,
        ]);

        expect($empty->initial_stop_loss_prettified)->toBeNull()
            ->and($empty->initial_take_profit_prettified)->toBeNull()
            ->and($empty->current_stop_loss_prettified)->toBeNull()
            ->and($empty->current_take_profit_prettified)->toBeNull()
            ->and($empty->risk_amount_prettified)->toBeNull()
            ->and($empty->risk_percent_prettified)->toBe('—')
            ->and($empty->balance_at_entry_prettified)->toBeNull()
            ->and($empty->gross_pnl_prettified)->toBeNull()
            ->and($empty->net_pnl_prettified)->toBeNull()
            ->and($empty->pnl_percent_prettified)->toBe('—')
            ->and($empty->planned_rr_prettified)->toBeNull()
            ->and($empty->r_multiple_prettified)->toBeNull()
            ->and($empty->average_exit_price_prettified)->toBeNull()
            ->and($empty->mae_price_prettified)->toBeNull()
            ->and($empty->mfe_price_prettified)->toBeNull();
    });

    it('exposes localized opened at, closed at and risk free accessors', function (): void {

        app(TimezoneContext::class)->set(timezone: 'Asia/Tehran');

        $trade = Trade::factory()->create([
            'opened_at'           => '2026-11-29 10:37:00',
            'closed_at'           => '2026-11-29 12:37:00',
            'became_risk_free_at' => '2026-11-29 11:37:00',
        ])->fresh();

        expect($trade->opened_at_local)->toBe('2026-11-29 14:07:00')
            ->and($trade->opened_at_tz)->toBe('1405-09-08 14:07:00')
            ->and($trade->opened_at_iso)->toBe('2026-11-29T10:37:00+00:00')
            ->and($trade->closed_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 12:37:00')
            ->and($trade->closed_at_local)->toBe('2026-11-29 16:07:00')
            ->and($trade->closed_at_tz)->toBe('1405-09-08 16:07:00')
            ->and($trade->closed_at_iso)->toBe('2026-11-29T12:37:00+00:00')
            ->and($trade->became_risk_free_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 11:37:00')
            ->and($trade->became_risk_free_at_local)->toBe('2026-11-29 15:07:00');

        $open = Trade::factory()->create([
            'closed_at'           => null,
            'became_risk_free_at' => null,
        ]);

        expect($open->closed_at_local)->toBeNull()
            ->and($open->closed_at_tz)->toBeNull()
            ->and($open->closed_at_iso)->toBeNull()
            ->and($open->became_risk_free_at_local)->toBeNull();
    });

    it('belongs to an account, company, symbol and import batch', function (): void {

        $company = Company::factory()->create();
        $account = Account::factory()->create(['company_id' => $company->id]);
        $symbol = Symbol::factory()->create();
        $batch = ImportBatch::factory()->create(['account_id' => $account->id]);

        $trade = Trade::factory()->create([
            'account_id'      => $account->id,
            'company_id'      => $company->id,
            'symbol_id'       => $symbol->id,
            'import_batch_id' => $batch->id,
        ]);

        expect($trade->account->is($account))->toBeTrue()
            ->and($trade->company->is($company))->toBeTrue()
            ->and($trade->symbol->is($symbol))->toBeTrue()
            ->and($trade->importBatch->is($batch))->toBeTrue();
    });

    it('has many exits ordered by exit time', function (): void {

        $trade = Trade::factory()->create();

        $later = TradeExit::factory()->create([
            'trade_id'  => $trade->id,
            'exited_at' => '2026-11-29 12:00:00',
        ]);

        $earlier = TradeExit::factory()->create([
            'trade_id'  => $trade->id,
            'exited_at' => '2026-11-29 10:00:00',
        ]);

        expect($trade->exits()->pluck('id')->all())->toBe([$earlier->id, $later->id]);
    });

    it('has many adjustments ordered by occurrence and filters them by type', function (): void {

        $trade = Trade::factory()->create();

        $later = TradeAdjustment::factory()->create([
            'trade_id'    => $trade->id,
            'type'        => AdjustmentType::StopLossMoved,
            'occurred_at' => '2026-11-29 12:00:00',
        ]);

        $takeProfit = TradeAdjustment::factory()->create([
            'trade_id'    => $trade->id,
            'type'        => AdjustmentType::TakeProfitMoved,
            'occurred_at' => '2026-11-29 11:00:00',
        ]);

        $earlier = TradeAdjustment::factory()->create([
            'trade_id'    => $trade->id,
            'type'        => AdjustmentType::StopLossMoved,
            'occurred_at' => '2026-11-29 10:00:00',
        ]);

        expect($trade->adjustments()->pluck('id')->all())->toBe([$earlier->id, $takeProfit->id, $later->id])
            ->and($trade->stopLossAdjustments()->pluck('id')->all())->toBe([$earlier->id, $later->id])
            ->and($trade->takeProfitAdjustments()->pluck('id')->all())->toBe([$takeProfit->id]);
    });

    it('belongs to many tags', function (): void {

        $trade = Trade::factory()->create();
        $tag = Tag::factory()->create();

        $trade->tags()->attach($tag->id);

        expect($trade->tags()->pluck('id')->all())->toBe([$tag->id])
            ->and($trade->tags->first()->pivot->created_at)->not->toBeNull();
    });

    it('has many attachments ordered by sort order and id', function (): void {

        $trade = Trade::factory()->create();

        $third = TradeAttachment::factory()->create([
            'trade_id'   => $trade->id,
            'sort_order' => 2,
        ]);

        $first = TradeAttachment::factory()->create([
            'trade_id'   => $trade->id,
            'sort_order' => 1,
        ]);

        $second = TradeAttachment::factory()->create([
            'trade_id'   => $trade->id,
            'sort_order' => 1,
        ]);

        expect($trade->attachments()->pluck('id')->all())->toBe([$first->id, $second->id, $third->id]);
    });

    it('belongs to many emotions with before and after phases', function (): void {

        $trade = Trade::factory()->create();
        $beforeEmotion = Emotion::factory()->create();
        $afterEmotion = Emotion::factory()->create();

        $trade->emotions()->attach($beforeEmotion->id, ['phase' => 'before']);
        $trade->emotions()->attach($afterEmotion->id, ['phase' => 'after']);

        expect($trade->emotions()->orderBy('emotions.id')->pluck('emotions.id')->all())->toBe([$beforeEmotion->id, $afterEmotion->id])
            ->and($trade->emotionsBefore()->pluck('emotions.id')->all())->toBe([$beforeEmotion->id])
            ->and($trade->emotionsAfter()->pluck('emotions.id')->all())->toBe([$afterEmotion->id]);
    });

    it('filters trades by account and symbol', function (): void {

        $firstAccount = Account::factory()->create();
        $secondAccount = Account::factory()->create();

        $firstTrade = Trade::factory()->create(['account_id' => $firstAccount->id]);
        $secondTrade = Trade::factory()->create(['account_id' => $secondAccount->id]);

        expect(Trade::query()->forAccount($firstAccount->id)->pluck('id')->all())->toBe([$firstTrade->id])
            ->and(Trade::query()->forAccount(null)->count())->toBe(2);

        $firstSymbol = Symbol::factory()->create();
        $secondSymbol = Symbol::factory()->create();

        $firstTrade->update(['symbol_id' => $firstSymbol->id]);
        $secondTrade->update(['symbol_id' => $secondSymbol->id]);

        expect(Trade::query()->forSymbol($firstSymbol->id)->pluck('id')->all())->toBe([$firstTrade->id])
            ->and(Trade::query()->forSymbol(null)->count())->toBe(2);
    });

    it('filters trades by direction, order type and status', function (): void {

        $buy = Trade::factory()->create([
            'direction'  => Direction::Buy,
            'order_type' => OrderType::Market,
            'status'     => TradeStatus::Open,
        ]);

        $sell = Trade::factory()->create([
            'direction'  => Direction::Sell,
            'order_type' => OrderType::Limit,
            'status'     => TradeStatus::Closed,
        ]);

        expect(Trade::query()->withDirection(Direction::Sell)->pluck('id')->all())->toBe([$sell->id])
            ->and(Trade::query()->withDirection('buy')->pluck('id')->all())->toBe([$buy->id])
            ->and(Trade::query()->withOrderType(OrderType::Limit)->pluck('id')->all())->toBe([$sell->id])
            ->and(Trade::query()->withOrderType('market')->pluck('id')->all())->toBe([$buy->id])
            ->and(Trade::query()->withStatus(TradeStatus::Closed)->pluck('id')->all())->toBe([$sell->id])
            ->and(Trade::query()->withStatus('open')->pluck('id')->all())->toBe([$buy->id])
            ->and(Trade::query()->withDirection(null)->count())->toBe(2)
            ->and(Trade::query()->withOrderType(null)->count())->toBe(2)
            ->and(Trade::query()->withStatus(null)->count())->toBe(2);
    });

    it('filters open and closed trades', function (): void {

        $open = Trade::factory()->create();
        $closed = Trade::factory()->closedWin()->create();

        expect(Trade::query()->open()->pluck('id')->all())->toBe([$open->id])
            ->and(Trade::query()->closed()->pluck('id')->all())->toBe([$closed->id]);
    });

    it('filters trades opened between two timestamps', function (): void {

        Trade::factory()->create(['opened_at' => '2026-11-01 00:00:00']);
        $middle = Trade::factory()->create(['opened_at' => '2026-11-15 00:00:00']);
        $last = Trade::factory()->create(['opened_at' => '2026-12-01 00:00:00']);

        expect(Trade::query()->openedBetween(
            from: CarbonImmutable::parse('2026-11-10 00:00:00'),
            to: CarbonImmutable::parse('2026-12-01 00:00:00'),
        )->pluck('id')->all())->toBe([$middle->id])
            ->and(Trade::query()->openedBetween(from: CarbonImmutable::parse('2026-11-10 00:00:00'))->pluck('id')->all())->toBe([$middle->id, $last->id])
            ->and(Trade::query()->openedBetween(to: CarbonImmutable::parse('2026-11-10 00:00:00'))->count())->toBe(1);
    });

    it('orders trades by the opened timestamp and id', function (): void {

        $older = Trade::factory()->create(['opened_at' => '2026-11-01 09:00:00']);
        $newer = Trade::factory()->create(['opened_at' => '2026-11-02 09:00:00']);
        $sameTime = Trade::factory()->create(['opened_at' => '2026-11-02 09:00:00']);

        expect(Trade::query()->orderedByOpened()->pluck('id')->all())->toBe([$sameTime->id, $newer->id, $older->id]);
    });

    it('filters trades closed before and between timestamps', function (): void {

        $first = Trade::factory()->closedWin()->create(['closed_at' => '2026-11-10 00:00:00']);
        $second = Trade::factory()->closedWin()->create(['closed_at' => '2026-11-20 00:00:00']);
        Trade::factory()->closedWin()->create(['closed_at' => '2026-12-01 00:00:00']);

        expect(Trade::query()->closedBefore(CarbonImmutable::parse('2026-11-15 00:00:00'))->pluck('id')->all())->toBe([$first->id])
            ->and(Trade::query()->closedBefore(null)->count())->toBe(3)
            ->and(Trade::query()->closedBetween(
                from: CarbonImmutable::parse('2026-11-15 00:00:00'),
                to: CarbonImmutable::parse('2026-12-01 00:00:00'),
            )->pluck('id')->all())->toBe([$second->id]);
    });

    it('searches notes, symbols, accounts and tags', function (): void {

        $symbol = Symbol::factory()->create(['name' => 'GBPJPY', 'display_name' => 'GBPJPY']);
        $account = Account::factory()->create(['name' => 'Prop Firm', 'client_id' => '998877']);

        $bySymbol = Trade::factory()->create(['symbol_id' => $symbol->id]);
        $byAccount = Trade::factory()->create(['account_id' => $account->id]);
        $byNotes = Trade::factory()->create(['notes' => 'retest of prior high']);
        $byTag = Trade::factory()->create();
        Trade::factory()->create();

        $tag = Tag::factory()->create(['name' => 'Asia session']);
        $byTag->tags()->attach($tag->id);

        expect(Trade::query()->search('GBPJPY')->pluck('id')->all())->toBe([$bySymbol->id])
            ->and(Trade::query()->search('Prop Firm')->pluck('id')->all())->toBe([$byAccount->id])
            ->and(Trade::query()->search('998877')->pluck('id')->all())->toBe([$byAccount->id])
            ->and(Trade::query()->search('retest')->pluck('id')->all())->toBe([$byNotes->id])
            ->and(Trade::query()->search('Asia session')->pluck('id')->all())->toBe([$byTag->id])
            ->and(Trade::query()->search('   ')->count())->toBe(5);
    });

    it('filters trades by tag', function (): void {

        $tag = Tag::factory()->create();
        $tagged = Trade::factory()->create();
        $tagged->tags()->attach($tag->id);
        Trade::factory()->create();

        expect(Trade::query()->forTag($tag->id)->pluck('id')->all())->toBe([$tagged->id])
            ->and(Trade::query()->forTag(null)->count())->toBe(2);
    });

    it('computes remaining lots, open and closed flags and the outcome', function (): void {

        $partial = Trade::factory()->create([
            'lot_size'    => '1.0000000000',
            'exited_lots' => '0.4000000000',
        ]);

        expect($partial->remainingLots())->toBe('0.6')
            ->and($partial->isOpen())->toBeTrue()
            ->and($partial->isClosed())->toBeFalse()
            ->and($partial->outcome())->toBeNull();

        $overExited = Trade::factory()->create([
            'lot_size'    => '0.5000000000',
            'exited_lots' => '0.7500000000',
        ]);

        expect($overExited->remainingLots())->toBe('0');

        $win = Trade::factory()->closedWin()->create();
        $loss = Trade::factory()->closedLoss()->create();
        $breakeven = Trade::factory()->closedWin()->create(['net_pnl' => '0.0000000000']);

        expect($win->isClosed())->toBeTrue()
            ->and($win->isOpen())->toBeFalse()
            ->and($win->outcome())->toBe(TradeOutcome::Win)
            ->and($loss->outcome())->toBe(TradeOutcome::Loss)
            ->and($breakeven->outcome())->toBe(TradeOutcome::Breakeven);
    });

    it('falls back to the trade id in the label when the symbol is missing', function (): void {

        $symbol = Symbol::factory()->gold()->create();
        $trade = Trade::factory()->create([
            'symbol_id' => $symbol->id,
            'direction' => Direction::Sell,
        ]);

        $symbol->delete();

        $fresh = Trade::query()->findOrFail($trade->id);

        expect($fresh->label())->toBe('#' . $trade->id . ' · Sell');
    });

    it('soft deletes and restores', function (): void {

        $trade = Trade::factory()->create();

        $trade->delete();

        expect(Trade::query()->find($trade->id))->toBeNull()
            ->and(Trade::withTrashed()->findOrFail($trade->id)->trashed())->toBeTrue();

        Trade::withTrashed()->findOrFail($trade->id)->restore();

        expect(Trade::query()->find($trade->id))->not->toBeNull();
    });
});
