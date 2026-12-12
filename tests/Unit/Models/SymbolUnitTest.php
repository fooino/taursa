<?php

namespace Tests\Unit\Models;

use App\Enums\SymbolType;
use App\Models\Company;
use App\Models\Symbol;
use App\Models\Trade;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Symbol model', function (): void {

    it('serializes the factory attributes, casts and label', function (): void {

        $symbol = Symbol::factory()->create([
            'name'         => 'EURUSD',
            'display_name' => 'Euro / US Dollar',
            'type'         => SymbolType::Forex,
            'is_active'    => true,
            'priority'     => 7,
        ]);

        expect($symbol->name)->toBe('EURUSD')
            ->and($symbol->display_name)->toBe('Euro / US Dollar')
            ->and($symbol->label())->toBe('Euro / US Dollar')
            ->and($symbol->type)->toBe(SymbolType::Forex)
            ->and($symbol->is_active)->toBeTrue()
            ->and($symbol->priority)->toBe(7);
    });

    it('falls back to the name when the display name is missing', function (): void {

        $symbol = Symbol::factory()->create([
            'name'         => 'GBPUSD',
            'display_name' => null,
        ]);

        expect($symbol->label())->toBe('GBPUSD');
    });

    it('belongs to many companies with pivot specifications', function (): void {

        $symbol = Symbol::factory()->create();
        $company = Company::factory()->create();

        $symbol->companies()->syncWithoutDetaching([
            $company->id => [
                'contract_size' => '100.0000000000',
                'point_size'    => '0.0010000000',
            ],
        ]);

        $attached = $symbol->companies()->whereKey($company->id)->firstOrFail();

        expect($symbol->companies()->count())->toBe(1)
            ->and(number((string) $attached->pivot->contract_size))->toBe('100')
            ->and(number((string) $attached->pivot->point_size))->toBe('0.001')
            ->and(number($symbol->contractSizeFor($company->id)))->toBe('100')
            ->and(number($symbol->pointSizeFor($company->id)))->toBe('0.001');
    });

    it('has many trades', function (): void {

        $symbol = Symbol::factory()->create();
        $trade = Trade::factory()->create(['symbol_id' => $symbol->id]);

        expect($symbol->trades()->pluck('id')->all())->toBe([$trade->id]);
    });

    it('filters active symbols', function (): void {

        $active = Symbol::factory()->create(['is_active' => true]);
        Symbol::factory()->create(['is_active' => false]);

        expect(Symbol::query()->active()->pluck('id')->all())->toBe([$active->id]);
    });

    it('orders symbols by priority then id', function (): void {

        $low = Symbol::factory()->create(['priority' => 1]);
        $high = Symbol::factory()->create(['priority' => 10]);
        $samePriority = Symbol::factory()->create(['priority' => 10]);

        expect(Symbol::query()->orderedByPriority()->pluck('id')->all())->toBe([
            $high->id,
            $samePriority->id,
            $low->id,
        ]);
    });

    it('soft deletes and restores', function (): void {

        $symbol = Symbol::factory()->create();

        $symbol->delete();

        expect(Symbol::query()->find($symbol->id))->toBeNull()
            ->and(Symbol::withTrashed()->findOrFail($symbol->id)->trashed())->toBeTrue();

        Symbol::withTrashed()->findOrFail($symbol->id)->restore();

        expect(Symbol::query()->find($symbol->id))->not->toBeNull();
    });
});
