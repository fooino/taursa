<?php

namespace App\Actions\Symbols;

use App\Domain\Data\SymbolData;
use App\Models\Company;
use App\Models\Symbol;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final readonly class SaveSymbolAction
{
    public function execute(SymbolData $data, Symbol|null $symbol = null, UploadedFile|null $logo = null): Symbol
    {
        return DB::transaction(function () use ($data, $symbol, $logo): Symbol {

            $attributes = [
                'name'           => $data->name,
                'display_name'   => $data->displayName,
                'icon'           => $data->icon,
                'type'           => $data->type,
                'base_currency'  => $data->baseCurrency,
                'quote_currency' => $data->quoteCurrency,
                'is_active'      => $data->isActive,
            ];

            if ($logo !== null) {

                if ($symbol?->logo_path !== null) {

                    Storage::disk(name: 'public')->delete(paths: $symbol->logo_path);
                }

                $attributes['logo_path'] = Storage::disk(name: 'public')->putFileAs(
                    path: 'symbols',
                    file: $logo,
                    name: Str::ulid()->toBase32() . '.' . ($logo->extension() ?: 'png'),
                );
            }

            $wasCreating = $symbol === null;

            if ($wasCreating) {

                $attributes['priority'] = (int) Symbol::query()->max('priority') + FOOINO_PRIORITY_STEP;

                $symbol = Symbol::query()->create($attributes);
            } else {
                $symbol->update($attributes);
            }

            $specification = [
                'contract_size' => $data->contractSize,
                'point_size'    => $data->pointSize,
            ];

            if ($wasCreating) {

                $companyIds = Company::query()
                    ->pluck(column: 'id')
                    ->map(static fn($companyId): int => (int) $companyId)
                    ->all();

                $symbol->companies()->sync(array_fill_keys($companyIds, $specification));
            } else {

                $symbol->companies()->syncWithoutDetaching([
                    $data->companyId => $specification,
                ]);
            }

            return $symbol->refresh();
        });
    }
}
