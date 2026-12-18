<?php

namespace Database\Factories;

use App\Enums\TradeEmotionPhase;
use App\Models\Emotion;
use App\Models\Trade;
use App\Models\TradeEmotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradeEmotion>
 */
final class TradeEmotionFactory extends Factory
{
    protected $model = TradeEmotion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trade_id'   => Trade::factory(),
            'emotion_id' => Emotion::factory(),
            'phase'      => TradeEmotionPhase::Before,
        ];
    }
}
