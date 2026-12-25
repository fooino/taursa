<?php

namespace Tests\Unit\Models;

use App\Models\Trade;
use App\Models\TradeExit;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Trade exit model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $tradeExit = TradeExit::factory()->create([
            'exited_at' => '2026-11-29 10:37:00',
            'price'     => '4040.1000000000',
            'lot_size'  => '0.0500000000',
        ])->fresh();

        expect($tradeExit->exited_at)->toBe('2026-11-29 10:37:00')
            ->and($tradeExit->label())->toBe('Exit At 4,040.1')
            ->and($tradeExit->price_prettified)->toBe('4,040.1')
            ->and($tradeExit->lot_size_prettified)->toBe('0.05');
    });

    it('filters exits by trade with the forTrade scope', function (): void {

        $trade = Trade::factory()->create();
        $other = Trade::factory()->create();
        $exit = TradeExit::factory()->create(['trade_id' => $trade->id]);
        TradeExit::factory()->create(['trade_id' => $other->id]);

        expect(TradeExit::query()->forTrade($trade->id)->pluck('id')->all())->toBe([$exit->id])
            ->and(TradeExit::query()->forTrade(null)->count())->toBe(2);
    });

    it('orders exits chronologically with the ordered scope', function (): void {

        $later = TradeExit::factory()->create(['exited_at' => '2026-11-29 12:00:00']);
        $earlier = TradeExit::factory()->create(['exited_at' => '2026-11-29 10:00:00']);

        expect(TradeExit::query()->ordered()->pluck('id')->all())->toBe([$earlier->id, $later->id]);
    });

    it('belongs to a trade', function (): void {

        $trade = Trade::factory()->create();
        $tradeExit = TradeExit::factory()->create(['trade_id' => $trade->id]);

        expect($tradeExit->trade->is($trade))->toBeTrue();
    });
});
