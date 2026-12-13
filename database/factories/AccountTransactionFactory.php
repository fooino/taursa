<?php

namespace Database\Factories;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccountTransaction>
 */
final class AccountTransactionFactory extends Factory
{
    protected $model = AccountTransaction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'account_id'  => Account::factory(),
            'type'        => AccountTransactionType::Deposit,
            'amount'      => '1000.0000000000',
            'note'        => null,
            'occurred_at' => nowUtc(),
        ];
    }
}
