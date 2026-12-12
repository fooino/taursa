<?php

namespace App\Actions\Accounts;

use App\Domain\Data\AccountTransactionData;
use App\Models\Account;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;

final readonly class RecordAccountTransactionAction
{
    public function __construct(private RecalculateAccountBalanceAction $recalculateBalance) {}

    public function execute(Account $account, AccountTransactionData $data): AccountTransaction
    {
        return DB::transaction(function () use ($account, $data): AccountTransaction {

            $transaction = $account->transactions()
                ->create([
                    'type'        => $data->type,
                    'amount'      => $data->amount,
                    'occurred_at' => $data->occurredAt,
                    'note'        => $data->note,
                ]);

            $this->recalculateBalance->execute($account);

            return $transaction;
        });
    }
}
