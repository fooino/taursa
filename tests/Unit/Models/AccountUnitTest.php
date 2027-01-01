<?php

namespace Tests\Unit\Models;

use App\Enums\AccountTransactionType;
use App\Enums\AccountType;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\Company;
use App\Models\Symbol;
use App\Models\Trade;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Account model', function (): void {

    it('serializes the factory attributes, casts, accessors and label', function (): void {

        $account = Account::factory()->create([
            'client_id'                  => '123456',
            'name'                       => 'Growth',
            'type'                       => AccountType::Real,
            'balance'                    => '12000.5000000000',
            'current_balance'            => '11000.2500000000',
            'max_drawdown_percent'       => '10.00000',
            'max_drawdown_amount'        => '1000.0000000000',
            'daily_max_drawdown_percent' => null,
            'daily_max_drawdown_amount'  => '250.5000000000',
            'target_percent'             => '20.00000',
            'target_amount'              => '2000.0000000000',
            'daily_start_balance'        => '10500.0000000000',
        ]);

        expect($account->client_id)->toBe('123456')
            ->and($account->name)->toBe('Growth')
            ->and($account->type)->toBe(AccountType::Real)
            ->and($account->currency)->toBe('USD')
            ->and($account->balance_prettified)->toBe('12,000.5')
            ->and($account->current_balance_prettified)->toBe('11,000.25')
            ->and($account->max_drawdown_percent_prettified)->toBe('10%')
            ->and($account->max_drawdown_amount_prettified)->toBe('1,000')
            ->and($account->daily_max_drawdown_percent_prettified)->toBe('—')
            ->and($account->daily_max_drawdown_amount_prettified)->toBe('250.5')
            ->and($account->target_percent_prettified)->toBe('20%')
            ->and($account->target_amount_prettified)->toBe('2,000')
            ->and($account->daily_start_balance_prettified)->toBe('10,500')
            ->and($account->label())->toBe('123456(Growth)');
    });

    it('computes drawdown floors and the target level', function (): void {

        $account = Account::factory()->create([
            'balance'                   => '10000.0000000000',
            'max_drawdown_amount'       => '2000.0000000000',
            'daily_start_balance'       => '9000.0000000000',
            'daily_max_drawdown_amount' => '1000.0000000000',
            'target_amount'             => '5000.0000000000',
        ]);

        expect($account->maxDrawdownFloor())->toBe('8000')
            ->and($account->dailyDrawdownFloor())->toBe('8000')
            ->and($account->targetLevel())->toBe('15000')
            ->and($account->hasGuardrail())->toBeTrue();

        $account = Account::factory()->create([
            'max_drawdown_amount'       => null,
            'daily_start_balance'       => null,
            'daily_max_drawdown_amount' => null,
            'target_amount'             => null,
        ]);

        expect($account->maxDrawdownFloor())->toBeNull()
            ->and($account->dailyDrawdownFloor())->toBeNull()
            ->and($account->targetLevel())->toBeNull()
            ->and($account->hasGuardrail())->toBeFalse();
    });

    it('belongs to a company', function (): void {

        $company = Company::factory()->create();
        $account = Account::factory()->create(['company_id' => $company->id]);

        expect($account->company->is($company))->toBeTrue();
    });

    it('has many trades, closed trades and open trades', function (): void {

        $company = Company::factory()->create();
        $account = Account::factory()->create(['company_id' => $company->id]);
        $symbol = Symbol::factory()->create();

        $openTrade = Trade::factory()->create([
            'account_id' => $account->id,
            'company_id' => $company->id,
            'symbol_id'  => $symbol->id,
        ]);

        $closedTrade = Trade::factory()->closedWin()->create([
            'account_id' => $account->id,
            'company_id' => $company->id,
            'symbol_id'  => $symbol->id,
        ]);

        expect($account->trades()->orderBy('id')->pluck('id')->all())->toBe([$openTrade->id, $closedTrade->id])
            ->and($account->openTrades()->pluck('id')->all())->toBe([$openTrade->id])
            ->and($account->closedTrades()->pluck('id')->all())->toBe([$closedTrade->id]);
    });

    it('has many transactions, deposits and withdrawals', function (): void {

        $account = Account::factory()->create();

        $deposit = AccountTransaction::factory()->create([
            'account_id' => $account->id,
            'type'       => AccountTransactionType::Deposit,
        ]);

        $withdrawal = AccountTransaction::factory()->create([
            'account_id' => $account->id,
            'type'       => AccountTransactionType::Withdrawal,
        ]);

        expect($account->transactions()->orderBy('id')->pluck('id')->all())->toBe([$deposit->id, $withdrawal->id])
            ->and($account->deposits()->pluck('id')->all())->toBe([$deposit->id])
            ->and($account->withdrawals()->pluck('id')->all())->toBe([$withdrawal->id]);
    });

    it('filters by id with the forId scope', function (): void {

        $account = Account::factory()->create();
        $other = Account::factory()->create();

        expect(Account::query()->forId($account->id)->pluck('id')->all())->toBe([$account->id])
            ->and(Account::query()->forId(null)->count())->toBe(2)
            ->and(Account::query()->forId($other->id)->pluck('id')->all())->toBe([$other->id]);
    });

    it('filters accounts whose drawdowns can be calculated with the drawdownsCalculatable scope', function (): void {

        $neverCalculated = Account::factory()->create([
            'max_drawdown_percent'    => '10',
            'drawdowns_calculated_on' => null,
        ]);

        $stale = Account::factory()->create([
            'target_percent'          => '20',
            'drawdowns_calculated_on' => substr(utcAddDays(value: nowUtc(), days: -1), 0, 10),
        ]);

        Account::factory()->create([
            'daily_max_drawdown_percent' => '5',
            'drawdowns_calculated_on'    => currentDate(),
        ]);

        Account::factory()->create();

        expect(Account::query()->drawdownsCalculatable()->orderBy('id')->pluck('id')->all())
            ->toBe([$neverCalculated->id, $stale->id]);
    });

    it('orders by priority with the orderedByPriority scope', function (): void {

        $low = Account::factory()->create(['priority' => 1]);
        $high = Account::factory()->create(['priority' => 9]);
        $mid = Account::factory()->create(['priority' => 4]);

        expect(Account::query()->orderedByPriority()->pluck('id')->all())->toBe([$high->id, $mid->id, $low->id]);
    });

    it('soft deletes and restores', function (): void {

        $account = Account::factory()->create();

        $account->delete();

        expect(Account::query()->find($account->id))->toBeNull()
            ->and(Account::withTrashed()->findOrFail($account->id)->trashed())->toBeTrue();

        Account::withTrashed()->findOrFail($account->id)->restore();

        expect(Account::query()->find($account->id))->not->toBeNull();
    });
});
