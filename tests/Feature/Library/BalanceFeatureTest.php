<?php

namespace Tests\Feature\Library;

use App\Enums\AccountTransactionType;
use App\Livewire\Accounts\Balance;
use App\Models\Account;
use App\Models\AccountTransaction;
use Livewire\Livewire;

describe('Balance transactions', function (): void {

    it('records a deposit from the modal', function (): void {
        $account = Account::factory()->create(['balance' => '10000']);

        Livewire::test(Balance::class, ['account' => $account])
            ->call('create')
            ->assertSet('showForm', true)
            ->set('type', 'deposit')
            ->set('amount', '2,500.50')
            ->set('occurredAt', '2026-12-13 10:00:00')
            ->set('note', 'Top up')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('balance-updating')
            ->assertSet('showForm', false);

        $transaction = AccountTransaction::query()->firstOrFail();

        expect($transaction->type)->toBe(AccountTransactionType::Deposit)
            ->and(number($transaction->amount))->toBe('2500.5')
            ->and($transaction->occurred_at)->toBe('2026-12-13 10:00:00')
            ->and($transaction->note)->toBe('Top up')
            ->and(number($account->fresh()->current_balance))->toBe('12500.5');
    });

    it('edits a transaction and recalculates the balance', function (): void {
        $account = Account::factory()->create(['balance' => '10000']);
        $transaction = $account->transactions()->create([
            'type'        => AccountTransactionType::Deposit,
            'amount'      => '1000',
            'occurred_at' => '2026-12-13 10:00:00',
            'note'        => 'Original',
        ]);

        Livewire::test(Balance::class, ['account' => $account])
            ->call('edit', $transaction->id)
            ->assertSet('showForm', true)
            ->set('type', 'withdrawal')
            ->set('amount', '250')
            ->set('occurredAt', '2026-12-14 09:30:00')
            ->set('note', 'Corrected')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $transaction->refresh();

        expect($transaction->type)->toBe(AccountTransactionType::Withdrawal)
            ->and(number($transaction->amount))->toBe('250')
            ->and($transaction->occurred_at)->toBe('2026-12-14 09:30:00')
            ->and($transaction->note)->toBe('Corrected')
            ->and(number($account->fresh()->current_balance))->toBe('9750');
    });

    it('rejects a withdrawal that exceeds the available balance', function (): void {

        $account = Account::factory()->create(['balance' => '10000']);

        Livewire::test(Balance::class, ['account' => $account])
            ->call('create')
            ->set('type', 'withdrawal')
            ->set('amount', '15000')
            ->set('occurredAt', '2026-12-13 10:00:00')
            ->call('save')
            ->assertHasErrors('amount');

        expect(AccountTransaction::query()->count())->toBe(0);
    });

    it('rejects an edited withdrawal that exceeds the available balance', function (): void {

        $account = Account::factory()->create(['balance' => '10000']);
        $transaction = $account->transactions()->create([
            'type'        => AccountTransactionType::Deposit,
            'amount'      => '1000',
            'occurred_at' => '2026-12-13 10:00:00',
            'note'        => 'Original',
        ]);

        Livewire::test(Balance::class, ['account' => $account])
            ->call('edit', $transaction->id)
            ->set('type', 'withdrawal')
            ->set('amount', '15000')
            ->set('occurredAt', '2026-12-13 10:00:00')
            ->call('save')
            ->assertHasErrors('amount');

        expect($transaction->fresh()->type)->toBe(AccountTransactionType::Deposit)
            ->and(number($transaction->fresh()->amount))->toBe('1000');
    });

    it('rejects an invalid transaction date', function (): void {
        $account = Account::factory()->create();

        Livewire::test(Balance::class, ['account' => $account])
            ->call('create')
            ->set('amount', '100')
            ->set('occurredAt', 'not-a-date')
            ->call('save')
            ->assertHasErrors('occurredAt');

        expect(AccountTransaction::query()->count())->toBe(0);
    });
});
