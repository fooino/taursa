<?php

namespace Database\Factories;

use App\Enums\ImportStatus;
use App\Enums\TradeSource;
use App\Models\Account;
use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
final class ImportBatchFactory extends Factory
{
    protected $model = ImportBatch::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id'           => Account::factory(),
            'source'               => TradeSource::Manual,
            'original_filename'    => fake()->word() . '.html',
            'status'               => ImportStatus::Pending,
            'statement_utc_offset' => 0,
            'statement_from'       => null,
            'statement_to'         => null,
            'imported_count'       => 0,
            'updated_count'        => 0,
            'skipped_count'        => 0,
            'error_message'        => null,
            'meta'                 => null,
        ];
    }
}
