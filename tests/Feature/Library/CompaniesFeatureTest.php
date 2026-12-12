<?php

namespace Tests\Feature\Library;

use App\Livewire\Companies\Index as CompaniesIndex;
use App\Models\Company;
use App\Models\User;
use Livewire\Livewire;

describe('Company CRUD', function (): void {

    it('companies page renders for the authenticated user', function (): void {
        $this->actingAs(User::factory()->create())
            ->get('/companies')
            ->assertOk()
            ->assertSee('Companies')
            ->assertSee('Add company');
    });

    it('a company can be created', function (): void {
        Livewire::test(CompaniesIndex::class)
            ->call('create')
            ->set('name', 'Combat Capital')
            ->set('uniqueName', 'Combat Capital Markets Ltd')
            ->call('save')
            ->assertHasNoErrors();

        $company = Company::query()->firstOrFail();

        expect($company->name)->toBe('Combat Capital')
            ->and($company->unique_name)->toBe('Combat Capital Markets Ltd');
    });

    it('a company can be edited', function (): void {
        $company = Company::factory()->create(['name' => 'Old Company']);

        Livewire::test(CompaniesIndex::class)
            ->call('edit', $company->id)
            ->set('name', 'New Company')
            ->set('uniqueName', 'New Company Ltd')
            ->call('save')
            ->assertHasNoErrors();

        expect($company->fresh()?->name)->toBe('New Company')
            ->and($company->fresh()?->unique_name)->toBe('New Company Ltd');
    });

    it('company unique names must be unique', function (): void {
        Company::factory()->create(['unique_name' => 'Combat Capital Markets Ltd']);

        Livewire::test(CompaniesIndex::class)
            ->call('create')
            ->set('name', 'Combat Capital')
            ->set('uniqueName', 'Combat Capital Markets Ltd')
            ->call('save')
            ->assertHasErrors('uniqueName');
    });
});
