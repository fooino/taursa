<?php

namespace Tests\Feature\Library;

use App\Enums\AccountType;
use App\Jobs\RefreshPropDrawdownsJob;
use App\Livewire\Accounts\Form as AccountForm;
use App\Livewire\Accounts\Index as AccountsIndex;
use App\Models\Account;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

describe('Account CRUD', function (): void {

    it('accounts page renders for the authenticated user', function (): void {

        $this->actingAs(User::factory()->create())
            ->get('/accounts')
            ->assertOk()
            ->assertSee('Accounts')
            ->assertSee('Add account');
    });

    it('guests can not open the accounts page', function (): void {

        $this->get('/accounts')->assertRedirect('/login');
    });

    it('an account can be created from the separate form page', function (): void {

        $company = Company::factory()->create();

        Livewire::test(AccountForm::class)
            ->set('name', 'Main account')
            ->set('companyId', $company->id)
            ->set('clientId', '10001')
            ->set('type', 'real')
            ->set('balance', '10000.50')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('accounts.index'));

        $account = Account::query()->firstOrFail();

        expect($account->name)->toBe('Main account')
            ->and($account->company_id)->toBe($company->id)
            ->and($account->client_id)->toBe('10001')
            ->and(number($account->balance))->toBe('10000.5')
            ->and($account->type)->toBe(AccountType::Real)
            ->and($account->priority)->toBeGreaterThan(0)
            ->and((int) session('taursa.selected_account_id'))->toBe($account->id);
    });

    it('prop accounts require their drawdown rules', function (): void {

        Livewire::test(AccountForm::class)
            ->set('name', 'Prop account')
            ->set('clientId', '20002')
            ->set('type', 'prop_demo')
            ->set('balance', '5000')
            ->call('save')
            ->assertHasErrors(['maxDrawdownPercent', 'dailyMaxDrawdownPercent', 'targetPercent']);
    });

    it('prop account types mark the drawdown and target fields as required', function (): void {

        Livewire::test(AccountForm::class)
            ->set('type', 'prop_demo')
            ->assertViewHas('isProp', true)
            ->assertViewHas('requiresTarget', true)
            ->set('type', 'prop_real')
            ->assertViewHas('isProp', true)
            ->assertViewHas('requiresTarget', false)
            ->set('type', 'real')
            ->assertViewHas('isProp', false)
            ->assertViewHas('requiresTarget', false);
    });

    it('dispatches the prop drawdown refresh job when an account is created or edited', function (): void {

        Queue::fake();

        $company = Company::factory()->create();

        Livewire::test(AccountForm::class)
            ->set('name', 'Main account')
            ->set('companyId', $company->id)
            ->set('clientId', '10001')
            ->set('type', 'real')
            ->set('balance', '10000')
            ->call('save')
            ->assertHasNoErrors();

        $account = Account::query()->firstOrFail();

        Queue::assertPushed(
            RefreshPropDrawdownsJob::class,
            static fn(RefreshPropDrawdownsJob $job): bool => $job->accountIds === $account->id && $job->delay === 5,
        );

        Livewire::test(AccountForm::class, ['account' => $account])
            ->set('name', 'Renamed account')
            ->call('save')
            ->assertHasNoErrors();

        Queue::assertPushedTimes(RefreshPropDrawdownsJob::class, 2);
    });

    it('an account can be moved to trash', function (): void {

        $account = Account::factory()->create();

        Livewire::test(AccountsIndex::class)
            ->call('requestDelete', $account->id)
            ->call('deleteAccount');

        expect(Account::query()->find($account->id))->toBeNull()
            ->and(Account::withTrashed()->find($account->id)?->trashed())->toBeTrue();
    });

    it('moves an account up and dispatches the order toast', function (): void {

        $top = Account::factory()->create(['name' => 'Top account', 'priority' => 200]);
        $bottom = Account::factory()->create(['name' => 'Bottom account', 'priority' => 100]);

        Livewire::test(AccountsIndex::class)
            ->call('moveUp', $bottom->id)
            ->assertDispatched('notify');

        expect($bottom->fresh()->priority)->toBe(200)
            ->and($top->fresh()->priority)->toBe(100);
    });
});
