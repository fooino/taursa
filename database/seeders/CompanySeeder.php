<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

final class CompanySeeder extends Seeder
{
    /**
     * Seed the broker companies known to Taursa.
     */
    public function run(): void
    {
        Company::query()->updateOrCreate(
            attributes: ['unique_name' => 'Combat Capital Markets Ltd'],
            values: ['name' => 'Combat Capital'],
        );
    }
}
