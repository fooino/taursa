<?php

namespace App\Actions\Accounts;

use App\Models\Account;
use App\Services\Accounts\AccountBalanceService;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final readonly class RefreshPropDrawdownsAction
{
    public function __construct(private AccountBalanceService $balanceService) {}

    /**
     * @param  Account|Collection<int, Account>  $accounts
     */
    public function execute(Account|Collection $accounts): void
    {
        DB::transaction(function () use ($accounts): void {

            $accounts = $accounts instanceof Account ? new Collection([$accounts]) : $accounts;

            $today = currentDate();

            foreach ($accounts as $account) {

                $startBalance = $this->balanceService->balanceAt(account: $account, at: $today . ' 00:00:00');

                $dailyAmount = $account->daily_max_drawdown_percent === null ? null : math(precision: Numbers::AMOUNT_DECIMALS)->divide(multiply($startBalance, $account->daily_max_drawdown_percent), 100);

                $maxAmount = $account->max_drawdown_percent === null ? null : math(precision: Numbers::AMOUNT_DECIMALS)->divide(multiply($account->balance, $account->max_drawdown_percent), 100);

                $targetAmount = $account->target_percent === null ? null : math(precision: Numbers::AMOUNT_DECIMALS)->divide(multiply($account->balance, $account->target_percent), 100);

                $account->update([
                    'daily_start_balance'       => $startBalance,
                    'daily_max_drawdown_amount' => $dailyAmount,
                    'max_drawdown_amount'       => $maxAmount,
                    'target_amount'             => $targetAmount,
                    'drawdowns_calculated_on'   => $today,
                ]);
            }
        });
    }
}
