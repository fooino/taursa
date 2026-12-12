<?php

namespace App\Services\Accounts;

use App\Models\Account;
use Carbon\CarbonImmutable;

final readonly class AccountBalanceService
{
    /**
     * Calculate the account balance at a point in time, or now when null.
     */
    public function balanceAt(Account $account, CarbonImmutable|null $at = null): string
    {
        $trades = $account->closedTrades()->closedBefore(at: $at);

        $realized = $trades->sum('net_pnl');
        $balance = $account->balance;

        if ($realized !== null) {
            $balance = sum($balance, (string) $realized);
        }

        $deposits = $account->deposits()->occurredAtOrBefore(at: $at)->sum('amount');
        $withdrawals = $account->withdrawals()->occurredAtOrBefore(at: $at)->sum('amount');

        if ($deposits !== null) {
            $balance = sum($balance, (string) $deposits);
        }

        if ($withdrawals !== null) {
            $balance = subtract($balance, (string) $withdrawals);
        }

        return $balance;
    }
}
