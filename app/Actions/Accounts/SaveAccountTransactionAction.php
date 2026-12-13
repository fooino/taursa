<?php

namespace App\Actions\Accounts;

use App\Domain\Data\AccountTransactionData;
use App\Models\Account;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;

final readonly class SaveAccountTransactionAction
{
    public function __construct(private RecalculateAccountBalanceAction $recalculateBalance) {}

    public function execute(Account $account, AccountTransactionData $data, AccountTransaction|null $transaction = null): AccountTransaction
    {
        return DB::transaction(function () use ($account, $data, $transaction): AccountTransaction {

            $attributes = [
                'type'        => $data->type,
                'amount'      => $data->amount,
                'occurred_at' => $data->occurredAt,
                'note'        => $data->note,
            ];

            if ($transaction === null) {
                $transaction = $account->transactions()->create($attributes);
            } else {
                $transaction->update($attributes);
            }

            $this->recalculateBalance->execute($account);

            return $transaction->refresh();
        });
    }
}
