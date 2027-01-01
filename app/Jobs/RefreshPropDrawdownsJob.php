<?php

namespace App\Jobs;

use App\Actions\Accounts\RefreshPropDrawdownsAction;
use App\Models\Account;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;

final class RefreshPropDrawdownsJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    /**
     * @param  int|array<int, int>  $accountIds
     */
    public function __construct(public int|array $accountIds)
    {
        $this->afterCommit = true;
    }

    public function handle(RefreshPropDrawdownsAction $action): void
    {
        $accountIds = is_array($this->accountIds) ? $this->accountIds : [$this->accountIds];

        $accounts = Account::query()->whereKey($accountIds)->get();

        $action->execute($accounts);
    }
}
