<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
final class AccountFactory extends Factory
{
    protected $model = Account::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id'      => Company::factory(),
            'name'            => fake()->words(nb: 2, asText: true),
            'type'            => AccountType::Demo,
            'client_id'       => (string) fake()->unique()->numberBetween(100000, 999999),
            'priority'        => 0,
            'current_balance' => '10000.0000000000',
            'balance'         => '10000.0000000000',
        ];
    }
}
