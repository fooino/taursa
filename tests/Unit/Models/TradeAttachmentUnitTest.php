<?php

namespace Tests\Unit\Models;

use App\Models\Trade;
use App\Models\TradeAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Trade attachment model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $attachment = TradeAttachment::factory()->create([
            'disk'          => 'public',
            'path'          => 'trades/1/chart.png',
            'original_name' => 'chart.png',
            'mime_type'     => 'image/png',
            'size'          => 2048,
            'caption'       => 'Entry',
            'sort_order'    => 3,
        ]);

        expect($attachment->disk)->toBe('public')
            ->and($attachment->path)->toBe('trades/1/chart.png')
            ->and($attachment->original_name)->toBe('chart.png')
            ->and($attachment->mime_type)->toBe('image/png')
            ->and($attachment->size)->toBe(2048)
            ->and($attachment->caption)->toBe('Entry')
            ->and($attachment->sort_order)->toBe(3)
            ->and($attachment->label())->toBe('chart.png');
    });

    it('orders attachments by sort order with the ordered scope', function (): void {

        $second = TradeAttachment::factory()->create(['sort_order' => 2]);
        $first = TradeAttachment::factory()->create(['sort_order' => 1]);

        expect(TradeAttachment::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id]);
    });

    it('belongs to a trade', function (): void {

        $trade = Trade::factory()->create();
        $attachment = TradeAttachment::factory()->create(['trade_id' => $trade->id]);

        expect($attachment->trade->is($trade))->toBeTrue();
    });
});
