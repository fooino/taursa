<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
final class TradeExit extends Model
{
    use HasActivityLog,
        HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'price'    => Numbers::amountCast(),
            'lot_size' => Numbers::amountCast(),
        ];
    }

    protected function getPricePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->price);
    }

    protected function getLotSizePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->lot_size);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function forTrade(Builder $query, int|null $tradeId = null): void
    {
        if (filled($tradeId)) {
            $query->where(column: $this->qualifyColumn(column: 'trade_id'), value: $tradeId);
        }
    }

    #[Scope]
    public function ordered(Builder $query): void
    {
        $query->orderBy(column: $this->qualifyColumn(column: 'exited_at'));
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return 'Exit At ' . numberFormat(number: $this->price);
    }
}
