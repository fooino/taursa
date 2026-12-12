<?php

namespace App\Actions\Companies;

use App\Domain\Data\CompanyData;
use App\Models\Company;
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
                return Company::query()->create($attributes);
            }

            $company->update($attributes);

            return $company->refresh();
        });
    }
}
