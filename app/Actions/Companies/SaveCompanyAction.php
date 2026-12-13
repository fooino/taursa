<?php

namespace App\Actions\Companies;

use App\Domain\Data\CompanyData;
use App\Models\Company;
use App\Models\Symbol;
use Illuminate\Support\Facades\DB;

final readonly class SaveCompanyAction
{
    public function execute(CompanyData $data, Company|null $company = null): Company
    {
        return DB::transaction(function () use ($data, $company): Company {

            $attributes = [
                'name'        => $data->name,
                'unique_name' => $data->uniqueName,
            ];

            if ($company === null) {

                $company = Company::query()->create($attributes);

                $this->attachSymbols(company: $company);

                return $company;
            }

            $company->update($attributes);

            return $company->refresh();
        });
    }

    /**
     * Attach every symbol to a new company using the first company as the sample.
     */
    private function attachSymbols(Company $company): void
    {
        $symbolIds = Symbol::query()->pluck(column: 'id');

        if ($symbolIds->isEmpty()) {

            return;
        }

        $sample = Company::query()->whereKeyNot($company->id)->orderBy(column: 'id')->first();

        $specifications = [];

        if ($sample !== null) {

            $specifications = DB::table(table: 'company_symbol')
                ->where(column: 'company_id', value: $sample->id)
                ->get(columns: ['symbol_id', 'contract_size', 'point_size'])
                ->keyBy('symbol_id')
                ->all();
        }

        $timestamp = nowUtc();
        $rows = [];

        foreach ($symbolIds as $symbolId) {
            
            $specification = $specifications[$symbolId] ?? null;

            $rows[] = [
                'company_id'    => $company->id,
                'symbol_id'     => $symbolId,
                'contract_size' => $specification?->contract_size ?? '100000.0000000000',
                'point_size'    => $specification?->point_size ?? '0.0000100000',
                'created_at'    => $timestamp,
                'updated_at'    => $timestamp,
            ];
        }

        DB::table(table: 'company_symbol')->insert(values: $rows);
    }
}
