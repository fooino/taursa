<?php

namespace Tests\Unit\Models;

use App\Enums\TradeEmotionPhase;
use App\Models\Emotion;
use App\Models\Trade;
use App\Models\TradeEmotion;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Trade emotion model', function (): void {

    it('creates a trade emotion from the factory', function (): void {

        $trade = Trade::factory()->create();
        $emotion = Emotion::factory()->create();

        $tradeEmotion = TradeEmotion::factory()->create([
            'trade_id'   => $trade->id,
            'emotion_id' => $emotion->id,
            'phase'      => 'after',
        ]);

        expect($tradeEmotion->trade_id)->toBe($trade->id)
            ->and($tradeEmotion->emotion_id)->toBe($emotion->id)
            ->and($tradeEmotion->phase)->toBe(TradeEmotionPhase::After);
    });

    it('returns the emotion label', function (): void {

        $emotion = Emotion::factory()->create(['name' => 'Confident']);
        $tradeEmotion = TradeEmotion::factory()->create(['emotion_id' => $emotion->id]);

        expect($tradeEmotion->label())->toBe('Confident');
    });

    it('falls back to the emotion id when the emotion is missing', function (): void {

        $tradeEmotion = new TradeEmotion(['emotion_id' => 999]);

        expect($tradeEmotion->label())->toBe('#999');
    });

    it('belongs to a trade', function (): void {

        $trade = Trade::factory()->create();
        $tradeEmotion = TradeEmotion::factory()->create(['trade_id' => $trade->id]);

        expect($tradeEmotion->trade->is($trade))->toBeTrue();
    });

    it('belongs to an emotion', function (): void {

        $emotion = Emotion::factory()->create();
        $tradeEmotion = TradeEmotion::factory()->create(['emotion_id' => $emotion->id]);

        expect($tradeEmotion->emotion->is($emotion))->toBeTrue();
    });
});
