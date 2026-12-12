<?php

namespace App\Models;

use App\Enums\AccountTransactionType;
use App\Models\Concerns\HasActivityLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class AccountTransaction extends Model
{
    use HasActivityLog,
        HasFactory,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type'        => AccountTransactionType::class,
            'occurred_at' => 'datetime',
        ];
    }

    protected function getAmountPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->amount);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function deposits(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'type'), value: AccountTransactionType::Deposit->value);
    }

    #[Scope]
    public function withdrawals(Builder $query): void
    {
        $query->where(column: $query->qualifyColumn(column: 'type'), value: AccountTransactionType::Withdrawal->value);
    }

    #[Scope]
    public function occurredAtOrBefore(Builder $query, CarbonImmutable|null $at): void
    {
        if ($at !== null) {
            $query->where(column: $query->qualifyColumn(column: 'occurred_at'), operator: '<=', value: $at);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->type->label() . ' ' . numberFormat(number: $this->amount);
    }
}
