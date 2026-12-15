<?php

namespace Tests\Feature;

use App\Models\Trade;

describe('Decimal persistence', function (): void {

    it('decimal columns keep twelve decimals through a database round trip', function (): void {
        $trade = Trade::factory()->create([
            'entry_price'       => '12.345678901234',
            'initial_stop_loss' => '10.987654321098',
            'lot_size'          => '0.123456789012',
            'risk_percent'      => '1.23457',
        ]);

        $fresh = Trade::query()->findOrFail($trade->id);

        expect($fresh->entry_price)->toBe('12.345678901234')
            ->and($fresh->initial_stop_loss)->toBe('10.987654321098')
            ->and($fresh->lot_size)->toBe('0.123456789012')
            ->and($fresh->risk_percent)->toBe('1.23457');
    });
});
