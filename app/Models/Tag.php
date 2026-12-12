<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class Tag extends Model
{
    use HasActivityLog,
        HasFactory,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trades(): BelongsToMany
    {
        return $this->belongsToMany(related: Trade::class, table: 'trade_tag')->withTimestamps();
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
    #[Scope]
    public function search(Builder $query, string $search): void
    {
        $search = trim($search);

        if ($search !== '') {
            $query->where(column: $query->qualifyColumn(column: 'name'), operator: 'like', value: '%' . $search . '%');
        }
    }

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
