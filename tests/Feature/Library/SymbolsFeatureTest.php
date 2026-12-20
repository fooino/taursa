<?php

namespace Tests\Feature\Library;

use App\Enums\SymbolType;
use App\Livewire\Symbols\Index as SymbolsIndex;
use App\Models\Company;
use App\Models\Symbol;
use App\Models\User;
use Livewire\Livewire;

describe('Symbol CRUD', function (): void {

    it('symbols page renders for the authenticated user', function (): void {
        $this->actingAs(User::factory()->create())
            ->get('/symbols')
            ->assertOk()
            ->assertSee('Symbols')
            ->assertSee('Add symbol');
    });

    it('a symbol can be created with a contract size for every company', function (): void {
        $selected = Company::factory()->create();
        $other = Company::factory()->create();

        Livewire::test(SymbolsIndex::class)
            ->call('create')
            ->set('companyId', $selected->id)
            ->set('name', 'xauusd')
            ->set('displayName', 'Gold')
            ->set('type', 'metal')
            ->set('baseCurrency', 'xau')
            ->set('quoteCurrency', 'usd')
            ->set('contractSize', '100')
            ->set('pointSize', '0.01')
            ->call('save')
            ->assertHasNoErrors();

        $symbol = Symbol::query()->firstOrFail();

        expect($symbol->name)->toBe('XAUUSD')
            ->and($symbol->companies()->count())->toBe(2)
            ->and(number($symbol->contractSizeFor($selected->id)))->toBe('100')
            ->and(number($symbol->pointSizeFor($selected->id)))->toBe('0.01')
            ->and(number($symbol->contractSizeFor($other->id)))->toBe('100')
            ->and(number($symbol->pointSizeFor($other->id)))->toBe('0.01')
            ->and($symbol->type)->toBe(SymbolType::Metal);
    });

    it('symbol names are unique', function (): void {
        $company = Company::factory()->create();
        Symbol::factory()->create(['name' => 'EURUSD']);

        Livewire::test(SymbolsIndex::class)
            ->call('create')
            ->set('companyId', $company->id)
            ->set('name', 'EURUSD')
            ->set('baseCurrency', 'EUR')
            ->set('quoteCurrency', 'USD')
            ->set('contractSize', '100000')
            ->call('save')
            ->assertHasErrors('name');
    });
});
