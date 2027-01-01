<?php

namespace Database\Factories;

use App\Models\Trade;
use App\Models\TradeAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TradeAttachment>
 */
final class TradeAttachmentFactory extends Factory
{
    protected $model = TradeAttachment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trade_id'      => Trade::factory(),
            'disk'          => 'public',
            'path'          => 'trades/' . fake()->uuid() . '.png',
            'original_name' => fake()->word() . '.png',
            'mime_type'     => 'image/png',
            'size'          => fake()->numberBetween(int1: 1024, int2: 5_000_000),
            'caption'       => null,
            'sort_order'    => 0,
        ];
    }
}
