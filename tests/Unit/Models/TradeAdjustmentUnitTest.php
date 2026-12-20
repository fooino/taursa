<?php

namespace Tests\Unit\Models;

use App\Enums\AdjustmentType;
use App\Models\Trade;
use App\Models\TradeAdjustment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Trade adjustment model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $adjustment = TradeAdjustment::factory()->create([
            'type'        => AdjustmentType::TakeProfitMoved,
            'occurred_at' => '2026-11-29 10:37:00',
            'from_price'  => '4030.1000000000',
            'to_price'    => '4040.2000000000',
        ])->fresh();

        expect($adjustment->type)->toBe(AdjustmentType::TakeProfitMoved)
            ->and($adjustment->occurred_at)->toBe('2026-11-29 10:37:00')
            ->and($adjustment->label())->toBe('Take profit moved')
            ->and($adjustment->from_price_prettified)->toBe('4,030.1')
            ->and($adjustment->to_price_prettified)->toBe('4,040.2');
    });

    it('returns null for a missing from price prettified value', function (): void {

        $adjustment = TradeAdjustment::factory()->create(['from_price' => null]);

        expect($adjustment->from_price_prettified)->toBeNull();
    });

    it('orders adjustments chronologically with the ordered scope', function (): void {

        $later = TradeAdjustment::factory()->create(['occurred_at' => '2026-11-29 12:00:00']);
        $earlier = TradeAdjustment::factory()->create(['occurred_at' => '2026-11-29 10:00:00']);

        expect(TradeAdjustment::query()->ordered()->pluck('id')->all())->toBe([$earlier->id, $later->id]);
    });

    it('belongs to a trade', function (): void {

        $trade = Trade::factory()->create();
        $adjustment = TradeAdjustment::factory()->create(['trade_id' => $trade->id]);

        expect($adjustment->trade->is($trade))->toBeTrue();
    });

    it('filters stop loss adjustments', function (): void {

        $stopLoss = TradeAdjustment::factory()->create(['type' => AdjustmentType::StopLossMoved]);
        TradeAdjustment::factory()->create(['type' => AdjustmentType::TakeProfitMoved]);

        expect(TradeAdjustment::query()->stopLoss()->pluck('id')->all())->toBe([$stopLoss->id]);
    });

    it('filters take profit adjustments', function (): void {

        TradeAdjustment::factory()->create(['type' => AdjustmentType::StopLossMoved]);
        $takeProfit = TradeAdjustment::factory()->create(['type' => AdjustmentType::TakeProfitMoved]);

        expect(TradeAdjustment::query()->takeProfit()->pluck('id')->all())->toBe([$takeProfit->id]);
    });
});
