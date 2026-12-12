<?php

namespace Tests\Unit\Models;

use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Models\AccountTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Account transaction model', function (): void {

    it('serializes the factory attributes, casts, accessors and label', function (): void {

        $account = Account::factory()->create();

        $transaction = AccountTransaction::factory()->create([
            'account_id'  => $account->id,
            'type'        => AccountTransactionType::Withdrawal,
            'amount'      => '2500.5000000000',
            'note'        => 'Monthly payout',
            'occurred_at' => '2026-12-01 10:30:00',
        ]);

        expect($transaction->type)->toBe(AccountTransactionType::Withdrawal)
            ->and(number($transaction->amount))->toBe('2500.5')
            ->and($transaction->amount_prettified)->toBe('2,500.5')
            ->and($transaction->note)->toBe('Monthly payout')
            ->and($transaction->occurred_at)->toBeInstanceOf(CarbonImmutable::class)
            ->and($transaction->occurred_at->format('Y-m-d H:i:s'))->toBe('2026-12-01 10:30:00')
            ->and($transaction->label())->toBe('Withdrawal 2,500.5');
    });

    it('belongs to an account', function (): void {

        $account = Account::factory()->create();

        $transaction = AccountTransaction::factory()->create(['account_id' => $account->id]);

        expect($transaction->account->is($account))->toBeTrue();
    });

    it('filters deposits and withdrawals with scopes', function (): void {

        $account = Account::factory()->create();

        $deposit = AccountTransaction::factory()->create([
            'account_id' => $account->id,
            'type'       => AccountTransactionType::Deposit,
        ]);

        $withdrawal = AccountTransaction::factory()->create([
            'account_id' => $account->id,
            'type'       => AccountTransactionType::Withdrawal,
        ]);

        expect(AccountTransaction::query()->deposits()->pluck('id')->all())->toBe([$deposit->id])
            ->and(AccountTransaction::query()->withdrawals()->pluck('id')->all())->toBe([$withdrawal->id]);
    });

    it('filters transactions up to a date with the occurredAtOrBefore scope', function (): void {

        $account = Account::factory()->create();

        $early = AccountTransaction::factory()->create([
            'account_id'  => $account->id,
            'occurred_at' => '2026-12-01 00:00:00',
        ]);

        AccountTransaction::factory()->create([
            'account_id'  => $account->id,
            'occurred_at' => '2026-12-03 00:00:00',
        ]);

        expect(AccountTransaction::query()->occurredAtOrBefore(CarbonImmutable::parse('2026-12-02'))->pluck('id')->all())
            ->toBe([$early->id])
            ->and(AccountTransaction::query()->occurredAtOrBefore(null)->count())->toBe(2);
    });

    it('soft deletes and restores', function (): void {

        $transaction = AccountTransaction::factory()->create();

        $transaction->delete();

        expect(AccountTransaction::query()->find($transaction->id))->toBeNull()
            ->and(AccountTransaction::withTrashed()->findOrFail($transaction->id)->trashed())->toBeTrue();

        AccountTransaction::withTrashed()->findOrFail($transaction->id)->restore();

        expect(AccountTransaction::query()->find($transaction->id))->not->toBeNull();
    });
});
