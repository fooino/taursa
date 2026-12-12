<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Guarded('id')]
final class EconomicEvent extends Model
{
    use HasActivityLog,
        HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'raw'          => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function betweenUtc(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where(column: $query->qualifyColumn(column: 'scheduled_at'), operator: '>=', value: $from)->where(column: $query->qualifyColumn(column: 'scheduled_at'), operator: '<=', value: $to);
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->title;
    }
}
