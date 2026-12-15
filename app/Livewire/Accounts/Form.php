<?php

namespace App\Livewire\Accounts;

use App\Actions\Accounts\SaveAccountAction;
use App\Domain\Data\AccountData;
use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Company;
use App\Support\Accounts\SelectedAccount;
use App\Support\Numbers;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Account')]
final class Form extends Component
{
    public int|null $accountId = null;

    public string|null $name = null;

    public int|null $companyId = null;

    public string|null $clientId = null;

    public string $type = 'demo';

    public string|null $balance = '10000';

    public string|null $dailyMaxDrawdownPercent = null;

    public string|null $maxDrawdownPercent = null;

    public string|null $targetPercent = null;

    public function mount(Account|null $account = null): void
    {
        if ($account === null) {
            return;
        }

        $this->accountId = $account->id;

        $this->name = nullIfBlank(value: $account->name);
        $this->companyId = $account->company_id;
        $this->clientId = nullIfBlank(value: $account->client_id);

        $this->type = $account->type->value;
        $this->balance = nullIfBlank(value: $account->balance);

        $this->dailyMaxDrawdownPercent = nullIfBlankOrZero(value: $account->daily_max_drawdown_percent);
        $this->maxDrawdownPercent = nullIfBlankOrZero(value: $account->max_drawdown_percent);
        $this->targetPercent = nullIfBlankOrZero(value: $account->target_percent);
    }

    public function save(SaveAccountAction $saveAccount): void
    {
        $validated = $this->doValidation();

        $isFirstAccount = $this->accountId === null && Account::count() === 0;

        $account = $this->accountId === null ? null : Account::findOrFail($this->accountId);

        $account = $saveAccount->execute(
            data: new AccountData(
                companyId: (int) $validated['companyId'],
                name: $validated['name'],
                clientId: $validated['clientId'],
                type: AccountType::from(value: $validated['type']),
                balance: $validated['balance'],
                dailyMaxDrawdownPercent: $validated['dailyMaxDrawdownPercent'],
                maxDrawdownPercent: $validated['maxDrawdownPercent'],
                targetPercent: $validated['targetPercent'],
            ),
            account: $account,
        );

        if ($isFirstAccount) {
            app(SelectedAccount::class)->set(account: $account);
        }

        session()->flash('status', $this->accountId === null ? 'Account created.' : 'Account updated.');

        $this->redirect(url: route('accounts.index'), navigate: true);
    }

    public function render(): View
    {
        return view(
            view: 'livewire.accounts.form',
            data: [

                'accountTypes'   => AccountType::cases(),
                'isProp'         => AccountType::tryFrom(value: $this->type)?->isProp() ?? false,
                'requiresTarget' => AccountType::tryFrom(value: $this->type)?->requiresTarget() ?? false,
                'companies'      => Company::query()
                    ->latest('id')
                    ->get(columns: ['id', 'name', 'unique_name']),
            ]
        )
            ->title($this->accountId === null ? 'New account' : 'Edit account');
    }

    private function doValidation(): array
    {
        $this->normalizeInputs();

        $accountType = AccountType::tryFrom(value: $this->type) ?? AccountType::Demo;

        return $this->validate(rules: [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'companyId' => [
                'required',
                'integer',
                Rule::exists(table: 'companies', column: 'id')->whereNull(column: 'deleted_at'),
            ],
            'clientId' => [
                'required',
                'string',
                'max:255',
                Rule::unique(table: 'accounts', column: 'client_id')->ignore(id: $this->accountId, idColumn: 'id'),
            ],
            'type' => [
                'required',
                Rule::enum(type: AccountType::class),
            ],
            'balance' => [
                'required',
                'numeric',
                Numbers::amountRule(),
                'gt:0',
            ],
            'dailyMaxDrawdownPercent' => [
                Rule::requiredIf($accountType->isProp()),
                'nullable',
                'numeric',
                Numbers::percentRule(),
                'gt:0',
                'lte:100',
            ],
            'maxDrawdownPercent' => [
                Rule::requiredIf($accountType->isProp()),
                'nullable',
                'numeric',
                Numbers::percentRule(),
                'gt:0',
                'lte:100',
            ],
            'targetPercent' => [
                Rule::requiredIf($accountType->requiresTarget()),
                'nullable',
                'numeric',
                Numbers::percentRule(),
                'gt:0',
                'lte:100',
            ],
        ]);
    }

    private function normalizeInputs(): void
    {
        $numeric = ['pipe' => static fn(mixed $value): mixed => $value === null ? null : sanitizeNumber(value: $value)];

        $this->name = prepareInput(value: $this->name);
        $this->clientId = prepareInput(value: $this->clientId);
        $this->type = prepareInput(value: $this->type);
        $this->balance = prepareInput(value: $this->balance, config: $numeric);

        $this->dailyMaxDrawdownPercent = prepareInput(value: $this->dailyMaxDrawdownPercent, config: ['nullOnZero' => true, ...$numeric]);
        $this->maxDrawdownPercent = prepareInput(value: $this->maxDrawdownPercent, config: ['nullOnZero' => true, ...$numeric]);
        $this->targetPercent = prepareInput(value: $this->targetPercent, config: ['nullOnZero' => true, ...$numeric]);
    }
}
