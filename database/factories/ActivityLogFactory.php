<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
final class ActivityLogFactory extends Factory
{
    protected $model = ActivityLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'log_name'          => null,
            'description'       => fake()->sentence(),
            'subject_type'      => null,
            'subject_id'        => null,
            'event'             => 'created',
            'causer_type'       => null,
            'causer_id'         => null,
            'attribute_changes' => null,
            'properties'        => null,
        ];
    }
}
