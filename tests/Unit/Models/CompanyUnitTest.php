<?php

namespace Tests\Unit\Models;

use App\Models\Account;
use App\Models\Company;
use App\Models\Symbol;
use App\Models\Trade;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Company model', function (): void {

    it('serializes the factory attributes and label accessor', function (): void {

        $company = Company::factory()->create([
            'name'        => 'Combat Capital Markets Ltd',
            'unique_name' => 'Combat Capital Markets Ltd',
        ]);

        expect($company->name)->toBe('Combat Capital Markets Ltd')
            ->and($company->unique_name)->toBe('Combat Capital Markets Ltd')
            ->and($company->label())->toBe('Combat Capital Markets Ltd');
    });

    it('has many accounts', function (): void {

        $company = Company::factory()->create();
        $account = Account::factory()->create(['company_id' => $company->id]);

        expect($company->accounts()->pluck('id')->all())->toBe([$account->id]);
    });

    it('belongs to many symbols with pivot specifications', function (): void {

        $company = Company::factory()->create();
        $symbol = Symbol::factory()->create();

        $company->symbols()->syncWithoutDetaching([
            $symbol->id => [
                'contract_size' => '100.0000000000',
                'point_size'    => '0.0010000000',
            ],
        ]);

        $attached = $company->symbols()->whereKey($symbol->id)->firstOrFail();

        expect($company->symbols()->count())->toBe(1)
            ->and(number((string) $attached->pivot->contract_size))->toBe('100')
            ->and(number((string) $attached->pivot->point_size))->toBe('0.001');
    });

    it('has many trades', function (): void {

        $company = Company::factory()->create();
        $account = Account::factory()->create(['company_id' => $company->id]);
        $symbol = Symbol::factory()->create();

        $trade = Trade::factory()->create([
            'account_id' => $account->id,
            'company_id' => $company->id,
            'symbol_id'  => $symbol->id,
        ]);

        expect($company->trades()->pluck('id')->all())->toBe([$trade->id]);
    });

    it('soft deletes and restores', function (): void {

        $company = Company::factory()->create();

        $company->delete();

        expect(Company::query()->find($company->id))->toBeNull()
            ->and(Company::withTrashed()->findOrFail($company->id)->trashed())->toBeTrue();

        Company::withTrashed()->findOrFail($company->id)->restore();

        expect(Company::query()->find($company->id))->not->toBeNull();
    });
});
