<?php

namespace App\Actions\Accounts;

use App\Domain\Data\AccountTransactionData;
use App\Jobs\RecalculateAccountBalanceJob;
use App\Jobs\RefreshPropDrawdownsJob;
use App\Models\Account;
use App\Models\AccountTransaction;
use Illuminate\Support\Facades\DB;

final readonly class SaveAccountTransactionAction
{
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

            RecalculateAccountBalanceJob::dispatch($account->id)->delay(delay: 1);
            RefreshPropDrawdownsJob::dispatch($account->id)->delay(delay: 2);

            return $transaction->refresh();
        });
    }
}
