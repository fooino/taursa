<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;
use App\Enums\AdjustmentType;
use App\Support\Numbers;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
final class TradeAdjustment extends Model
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
            'type'       => AdjustmentType::class,
            'from_price' => Numbers::amountCast(),
            'to_price'   => Numbers::amountCast(),
        ];
    }

    protected function getFromPricePrettifiedAttribute(): string|null
    {
        return $this->from_price === null ? null : numberFormat(number: $this->from_price);
    }

    protected function getToPricePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->to_price);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function ordered(Builder $query): void
    {
        $query->orderBy(column: $this->qualifyColumn(column: 'occurred_at'));
    }

    #[Scope]
    public function stopLoss(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'type'), value: AdjustmentType::StopLossMoved->value);
    }

    #[Scope]
    public function takeProfit(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'type'), value: AdjustmentType::TakeProfitMoved->value);
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->type->label();
    }
}
