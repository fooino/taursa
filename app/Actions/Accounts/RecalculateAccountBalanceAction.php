<?php

namespace App\Actions\Accounts;

use App\Models\Account;
use App\Services\Accounts\AccountBalanceService;
use Illuminate\Support\Facades\DB;

final readonly class RecalculateAccountBalanceAction
{
    public function __construct(private AccountBalanceService $balanceService) {}

    public function execute(Account|int $accountId): Account
    {
        $account = $accountId instanceof Account ? $accountId : Account::query()->findOrFail($accountId);

        return DB::transaction(function () use ($account): Account {

            $account->update([
                'current_balance' => $this->balanceService->balanceAt($account),
            ]);

            return $account->refresh();
        });
    }
}
