<?php

namespace Tests\Unit\Models;

use App\Enums\TradeEmotionPhase;
use App\Models\Emotion;
use App\Models\Trade;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Emotion model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $emotion = Emotion::factory()->create([
            'name'      => 'Confident',
            'emoji'     => '😎',
            'color'     => '#30d158',
            'is_active' => true,
        ]);

        expect($emotion->name)->toBe('Confident')
            ->and($emotion->emoji)->toBe('😎')
            ->and($emotion->color)->toBe('#30d158')
            ->and($emotion->is_active)->toBeTrue()
            ->and($emotion->label())->toBe('Confident');
    });

    it('casts is active to a boolean', function (): void {

        $emotion = Emotion::factory()->create(['is_active' => false]);

        expect($emotion->is_active)->toBeFalse();
    });

    it('filters active emotions with the active scope', function (): void {

        $active = Emotion::factory()->create(['is_active' => true]);
        Emotion::factory()->create(['is_active' => false]);

        expect(Emotion::query()->active()->pluck('id')->all())->toBe([$active->id]);
    });

    it('belongs to many trades with a phase pivot', function (): void {

        $trade = Trade::factory()->create();
        $emotion = Emotion::factory()->create();

        $trade->emotions()->attach($emotion->id, ['phase' => 'before']);

        $attached = $trade->emotions()->whereKey($emotion->id)->firstOrFail();

        expect($trade->emotions()->count())->toBe(1)
            ->and($attached->pivot->phase)->toBe(TradeEmotionPhase::Before);

        $trade->load('emotions');

        expect($trade->emotions->first()->phase())->toBe(TradeEmotionPhase::Before);
    });

    it('returns a null phase outside a pivot context', function (): void {

        $emotion = Emotion::factory()->create();

        expect($emotion->phase())->toBeNull();
    });
});
