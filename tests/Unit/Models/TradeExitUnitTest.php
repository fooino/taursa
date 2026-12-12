<?php

namespace Tests\Unit\Models;

use App\Models\Trade;
use App\Models\TradeExit;
use App\Support\Timezone\TimezoneContext;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Trade exit model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $tradeExit = TradeExit::factory()->create([
            'exited_at' => '2026-11-29 10:37:00',
            'price'     => '4040.1000000000',
            'lot_size'  => '0.0500000000',
        ])->fresh();

        expect($tradeExit->exited_at->format('Y-m-d H:i:s'))->toBe('2026-11-29 10:37:00')
            ->and($tradeExit->label())->toBe('Exit 4,040.1')
            ->and($tradeExit->price_prettified)->toBe('4,040.1')
            ->and($tradeExit->lot_size_prettified)->toBe('0.05');
    });

    it('exposes localized exited at accessors', function (): void {

        app(TimezoneContext::class)->set(timezone: 'Asia/Tehran');

        $tradeExit = TradeExit::factory()->create([
            'exited_at' => '2026-11-29 10:37:00',
        ])->fresh();

        expect($tradeExit->exited_at_local)->toBe('2026-11-29 14:07:00')
            ->and($tradeExit->exited_at_tz)->toBe('1405-09-08 14:07:00')
            ->and($tradeExit->exited_at_iso)->toBe('2026-11-29T10:37:00+00:00');
    });

    it('belongs to a trade', function (): void {

        $trade = Trade::factory()->create();
        $tradeExit = TradeExit::factory()->create(['trade_id' => $trade->id]);

        expect($tradeExit->trade->is($trade))->toBeTrue();
    });
});
