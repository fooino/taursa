<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\HasActivityLog;
use App\Models\Concerns\HasPriority;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class Account extends Model
{
    use HasActivityLog,
        HasFactory,
        HasPriority,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function company(): BelongsTo
    {
        return $this->belongsTo(related: Company::class);
    }

    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(related: AccountTransaction::class);
    }

    public function closedTrades(): HasMany
    {
        return $this->trades()->closed();
    }

    public function openTrades(): HasMany
    {
        return $this->trades()->open();
    }

    public function deposits(): HasMany
    {
        return $this->transactions()->deposits();
    }

    public function withdrawals(): HasMany
    {
        return $this->transactions()->withdrawals();
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type' => AccountType::class
        ];
    }

    protected function getCurrencyAttribute(): string
    {
        return 'USD';
    }

    protected function getBalancePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->balance);
    }

    protected function getCurrentBalancePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->current_balance);
    }

    protected function getMaxDrawdownPercentPrettifiedAttribute(): string
    {
        return $this->max_drawdown_percent === null ? '—' : numberFormat(number: $this->max_drawdown_percent) . '%';
    }

    protected function getMaxDrawdownAmountPrettifiedAttribute(): string|null
    {
        return $this->max_drawdown_amount === null ? null : numberFormat(number: $this->max_drawdown_amount);
    }

    protected function getDailyMaxDrawdownPercentPrettifiedAttribute(): string
    {
        return $this->daily_max_drawdown_percent === null ? '—' : numberFormat(number: $this->daily_max_drawdown_percent) . '%';
    }

    protected function getDailyMaxDrawdownAmountPrettifiedAttribute(): string|null
    {
        return $this->daily_max_drawdown_amount === null ? null : numberFormat(number: $this->daily_max_drawdown_amount);
    }

    protected function getTargetPercentPrettifiedAttribute(): string
    {
        return $this->target_percent === null ? '—' : numberFormat(number: $this->target_percent) . '%';
    }

    protected function getTargetAmountPrettifiedAttribute(): string|null
    {
        return $this->target_amount === null ? null : numberFormat(number: $this->target_amount);
    }

    protected function getDailyStartBalancePrettifiedAttribute(): string|null
    {
        return $this->daily_start_balance === null ? null : numberFormat(number: $this->daily_start_balance);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function forId(Builder $query, int|null $accountId = null): void
    {
        if ($accountId !== null) {
            $query->whereKey(id: $accountId);
        }
    }

    /**
     * Filter accounts whose prop drawdown limits can be calculated today.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    public function drawdownsCalculatable(Builder $query): void
    {
        $query
            ->where(function (Builder $query): void {
                $query
                    ->whereNotNull(columns: $query->qualifyColumn(column: 'daily_max_drawdown_percent'))
                    ->orWhereNotNull(column: $query->qualifyColumn(column: 'max_drawdown_percent'))
                    ->orWhereNotNull(column: $query->qualifyColumn(column: 'target_percent'));
            })
            ->where(function (Builder $query): void {
                $query
                    ->whereNull(columns: $query->qualifyColumn(column: 'drawdowns_calculated_on'))
                    ->orWhereDate(column: $query->qualifyColumn(column: 'drawdowns_calculated_on'), operator: '<', value: currentDate());
            });
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function label(): string
    {
        return $this->client_id . '(' . $this->name . ')';
    }

    public function maxDrawdownFloor(): string|null
    {
        if ($this->max_drawdown_amount === null) {
            return null;
        }

        return subtract($this->balance, $this->max_drawdown_amount);
    }

    public function dailyDrawdownFloor(): string|null
    {
        if ($this->daily_start_balance === null || $this->daily_max_drawdown_amount === null) {
            return null;
        }

        return subtract($this->daily_start_balance, $this->daily_max_drawdown_amount);
    }

    public function targetLevel(): string|null
    {
        if ($this->target_amount === null) {
            return null;
        }

        return sum($this->balance, $this->target_amount);
    }

    public function hasGuardrail(): bool
    {
        return $this->maxDrawdownFloor() !== null
            || $this->dailyDrawdownFloor() !== null
            || $this->targetLevel() !== null;
    }
}
