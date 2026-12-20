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

    public const string DEFAULT_COLOR = '#ff6b00';

    public const array COLORS = [
        '#ff6b00' => 'Orange',
        '#ffd60a' => 'Yellow',
        '#30d158' => 'Green',
        '#64d2ff' => 'Cyan',
        '#0a84ff' => 'Blue',
        '#bf5af2' => 'Purple',
        '#ff453a' => 'Red',
    ];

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
    protected function getColorAttribute(string|null $value): string
    {
        return $value ?? self::DEFAULT_COLOR;
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function forName(Builder $query, string|null $name = null): void
    {
        if (filled($name)) {
            $query->where(column: $this->qualifyColumn(column: 'name'), value: $name);
        }
    }

    /**
     * @param  int|float|array<int, int>|null  $ids
     */
    #[Scope]
    public function forIds(Builder $query, int|float|array|null $ids = null): void
    {
        if (filled($ids)) {
            $query->whereIn(
                column: $this->qualifyColumn(column: 'id'),
                values: is_array($ids) ? $ids : [$ids],
            );
        }
    }

    #[Scope]
    public function search(Builder $query, string|null $search = null): void
    {
        $search = trim((string) $search);

        if ($search !== '') {
            $query->where(column: $this->qualifyColumn(column: 'name'), operator: 'like', value: '%' . $search . '%');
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
