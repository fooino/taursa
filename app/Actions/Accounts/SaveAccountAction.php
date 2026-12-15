<?php

namespace App\Actions\Accounts;

use App\Domain\Data\AccountData;
use App\Jobs\RefreshPropDrawdownsJob;
use App\Models\Account;
use App\Support\Numbers;
use Illuminate\Support\Facades\DB;

final readonly class SaveAccountAction
{
    public function execute(AccountData $data, Account|null $account = null): Account
    {
        return DB::transaction(function () use ($data, $account): Account {

            $balance = $data->balance;

            $attributes = [
                'company_id'                 => $data->companyId,
                'name'                       => $data->name,
                'client_id'                  => $data->clientId,
                'type'                       => $data->type,
                'balance'                    => $balance,
                'daily_max_drawdown_percent' => $data->dailyMaxDrawdownPercent,
                'max_drawdown_percent'       => $data->maxDrawdownPercent,
                'target_percent'             => $data->targetPercent,
                'max_drawdown_amount'        => $data->maxDrawdownPercent === null ? null : math(precision: Numbers::AMOUNT_DECIMALS)->divide(multiply($balance, $data->maxDrawdownPercent), 100),
                'target_amount'              => $data->targetPercent === null ? null : math(precision: Numbers::AMOUNT_DECIMALS)->divide(multiply($balance, $data->targetPercent), 100),
                'daily_max_drawdown_amount'  => null,
                'daily_start_balance'        => null,
                'drawdowns_calculated_on'    => null,
            ];

            if ($account === null) {

                $attributes['priority'] = (int) Account::max('priority') + FOOINO_PRIORITY_STEP;
                $attributes['current_balance'] = $balance;

                $account = Account::create($attributes);
            } else {

                if (notEqual(num1: $account->balance, num2: $balance)) {

                    $attributes['current_balance'] = sum(
                        $account->current_balance,
                        subtract($balance, $account->balance),
                    );
                }

                $account->update($attributes);

                $account = $account->refresh();
            }

            RefreshPropDrawdownsJob::dispatch($account->id)->delay(delay: 5);

            return $account;
        });
    }
}
