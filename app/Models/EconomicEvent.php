<?php

namespace App\Models;

use App\Enums\EconomicEventImpact;
use App\Enums\EconomicEventSource;
use App\Models\Concerns\HasActivityLog;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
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
            'source' => EconomicEventSource::class,
            'impact' => EconomicEventImpact::class,
        ];
    }

    public function raw(): Attribute
    {
        return jsonAttribute();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function betweenUtc(Builder $query, string $from, string $to): void
    {
        $query
            ->where(column: $this->qualifyColumn(column: 'scheduled_at'), operator: '>=', value: $from)
            ->where(column: $this->qualifyColumn(column: 'scheduled_at'), operator: '<=', value: $to);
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
