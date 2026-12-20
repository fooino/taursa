<?php

namespace Database\Factories;

use App\Models\DailyNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyNote>
 */
final class DailyNoteFactory extends Factory
{
    protected $model = DailyNote::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'note_date'          => now()->subDays(fake()->unique()->numberBetween(0, 3650))->toDateString(),
            'pre_session_notes'  => null,
            'post_session_notes' => null,
            'market_notes'       => null,
        ];
    }
}
