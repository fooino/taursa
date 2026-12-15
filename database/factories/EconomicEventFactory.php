<?php

namespace Database\Factories;

use App\Enums\EconomicEventImpact;
use App\Enums\EconomicEventSource;
use App\Models\EconomicEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EconomicEvent>
 */
final class EconomicEventFactory extends Factory
{
    protected $model = EconomicEvent::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source'       => EconomicEventSource::ForexFactory->value,
            'external_id'  => (string) fake()->unique()->numerify('event-####'),
            'title'        => fake()->sentence(nbWords: 4),
            'currency'     => 'USD',
            'impact'       => EconomicEventImpact::High->value,
            'scheduled_at' => now()->addHour(),
            'actual'       => null,
            'forecast'     => null,
            'previous'     => null,
            'unit'         => null,
            'raw'          => null,
        ];
    }
}
