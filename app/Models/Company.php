<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class Company extends Model
{
    use HasActivityLog,
        HasFactory,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function accounts(): HasMany
    {
        return $this->hasMany(related: Account::class);
    }

    public function symbols(): BelongsToMany
    {
        return $this->belongsToMany(related: Symbol::class, table: 'company_symbol')
            ->withPivot(columns: ['contract_size', 'point_size'])
            ->withTimestamps();
    }

    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->name;
    }
}
