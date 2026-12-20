<?php

namespace App\Console\Commands;

use App\Actions\Accounts\RefreshPropDrawdownsAction;
use App\Models\Account;
use Illuminate\Console\Command;

final class RefreshPropDrawdownsCommand extends Command
{
    protected $signature = 'accounts:refresh-prop-drawdowns';

    protected $description = 'Calculate prop account drawdown amounts once per UTC day';

    public function handle(RefreshPropDrawdownsAction $action): int
    {
        $accounts = Account::query()->drawdownsCalculatable()->get();

        if ($accounts->isEmpty()) {

            $this->info('No prop accounts need a daily calculation.');

            return self::SUCCESS;
        }

        $action->execute($accounts);

        foreach ($accounts as $account) {
            $this->info(sprintf('Calculated prop limits for %s.', $account->label()));
        }

        return self::SUCCESS;
    }
}
