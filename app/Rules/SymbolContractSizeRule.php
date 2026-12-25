<?php

namespace App\Rules;

use App\Models\Account;
use App\Models\Symbol;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Closure;

final class SymbolContractSizeRule implements DataAwareRule, ValidationRule
{
    /**
     * @var array<string, mixed>
     */
    private array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $accountId = $this->data['account_id'] ?? null;
        $symbolId = $this->data['symbol_id'] ?? null;

        if (
            !is_numeric($accountId) ||
            !is_numeric($symbolId)
        ) {
            return;
        }

        $account = Account::query()->find($accountId);
        $symbol = Symbol::query()->with(relations: 'companies')->find($symbolId);

        if (
            $account === null ||
            $symbol === null
        ) {
            return;
        }

        if ($symbol->contractSizeFor(companyId: $account->company_id) === null) {

            $fail('The selected symbol has no contract size for the account company.');
        }
    }
}
