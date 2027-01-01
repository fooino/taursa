<?php

namespace App\Livewire\Accounts;

use App\Actions\Accounts\SaveAccountTransactionAction;
use App\Domain\Data\AccountTransactionData;
use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Support\Numbers;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Closure;

#[Title('Account balance')]
final class Balance extends Component
{
    public int $accountId;

    public string $type = 'deposit';

    public string|null $amount = null;

    public string|null $occurredAt = null;

    public string|null $note = null;

    public bool $showForm = false;

    public int|null $editingId = null;

    public function mount(Account $account): void
    {
        $this->accountId = $account->id;
    }

    /**
     * Open a blank transaction form.
     */
    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    /**
     * Load an existing transaction into the modal.
     */
    public function edit(int $transactionId): void
    {
        $account = Account::query()->findOrFail($this->accountId);
        $transaction = $account->transactions()->findOrFail($transactionId);

        $this->editingId = $transaction->id;
        $this->type = $transaction->type->value;
        $this->amount = $transaction->amount;
        $this->occurredAt = utcToLocal(value: $transaction->occurred_at);
        $this->note = $transaction->note;
        $this->showForm = true;
        $this->resetValidation();
    }

    /**
     * Close the transaction modal.
     */
    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function save(SaveAccountTransactionAction $saveAction): void
    {
        $validated = $this->doValidation();

        $account = Account::query()->findOrFail($this->accountId);

        $wasEditing = $this->editingId !== null;

        $data = new AccountTransactionData(
            type: AccountTransactionType::from(value: $validated['type']),
            amount: $validated['amount'],
            occurredAt: $validated['occurredAt'],
            note: $validated['note'],
        );

        $transaction = $this->editingId === null ? null : $account->transactions()->findOrFail($this->editingId);

        $saveAction->execute(account: $account, data: $data, transaction: $transaction);

        $this->dispatch('balance-updating');

        $this->showForm = false;
        $this->resetForm();

        $this->dispatch('notify', message: $wasEditing ? 'Transaction updated.' : 'Transaction recorded.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $numeric = ['pipe' => static fn(mixed $value): mixed => $value === null ? null : sanitizeNumber(value: $value)];

        $this->type = prepareInput(value: $this->type);
        $this->amount = prepareInput(value: $this->amount, config: $numeric);
        $this->occurredAt = localToUtc(value: prepareInput(value: $this->occurredAt));
        $this->note = prepareInput(value: $this->note);

        return $this->validate(
            rules: [
                'type' => [
                    'required',
                    Rule::enum(type: AccountTransactionType::class),
                ],
                'amount' => [
                    'required',
                    'numeric',
                    Numbers::amountRule(),
                    'gt:0',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        $this->ensureWithdrawalCoversBalance(amount: $value, fail: $fail);
                    },
                ],
                'occurredAt' => [
                    'required',
                    'date_format:Y-m-d H:i:s',
                ],
                'note' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ],
            messages: [
                'occurredAt.required'    => 'Enter a valid date and time.',
                'occurredAt.date_format' => 'Enter a valid date and time.',
            ]
        );
    }

    /**
     * Reject a withdrawal that would push the computed balance below zero.
     */
    private function ensureWithdrawalCoversBalance(mixed $amount, Closure $fail): void
    {
        if ($this->type !== AccountTransactionType::Withdrawal->value || !is_numeric($amount)) {
            return;
        }

        $account = Account::query()->findOrFail($this->accountId);

        $balance = $account->current_balance;

        if ($this->editingId !== null) {

            $transaction = $account->transactions()->findOrFail($this->editingId);

            $balance = $transaction->type === AccountTransactionType::Withdrawal ? sum($balance, $transaction->amount) : subtract($balance, $transaction->amount);
        }

        if (lessThan(subtract($balance, (string) $amount), 0)) {
            $fail('This withdrawal exceeds the available balance.');
        }
    }

    /**
     * Reset the modal form to its initial state.
     */
    private function resetForm(): void
    {
        $this->editingId = null;
        $this->type = 'deposit';
        $this->amount = null;
        $this->occurredAt = null;
        $this->note = null;
    }

    public function render(): View
    {
        $account = Account::query()->with(relations: 'company')->findOrFail($this->accountId);

        return view(
            view: 'livewire.accounts.balance',
            data: [
                'transactionTypes' => AccountTransactionType::cases(),
                'account'          => $account,
                'transactions'     => $account
                    ->transactions()
                    ->orderByDesc('occurred_at')
                    ->orderByDesc('id')
                    ->get(),
            ]
        )
            ->title('Account balance');
    }
}
