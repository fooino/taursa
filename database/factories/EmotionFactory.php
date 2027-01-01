<?php

namespace Database\Factories;

use App\Models\Emotion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Emotion>
 */
final class EmotionFactory extends Factory
{
    protected $model = Emotion::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'      => fake()->unique()->word(),
            'emoji'     => null,
            'color'     => null,
            'is_active' => true,
        ];
    }
}
