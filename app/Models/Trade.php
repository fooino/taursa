<?php

namespace App\Models;

use App\Models\Concerns\HasActivityLog;

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeOutcome;
use App\Enums\TradeEmotionPhase;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use App\Support\Numbers;
use App\Events\TradeClosed;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Guarded('id')]
final class Trade extends Model
{
    use HasActivityLog,
        HasFactory,
        SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Model Events
    |--------------------------------------------------------------------------
    */
    protected static function booted(): void
    {
        self::saved(function (Trade $trade): void {
            if (
                $trade->status === TradeStatus::Closed &&
                ($trade->wasChanged('status') || $trade->wasChanged('net_pnl'))
            ) {
                TradeClosed::dispatch($trade);
            }
        });

        self::deleted(function (Trade $trade): void {
            if ($trade->status === TradeStatus::Closed) {
                TradeClosed::dispatch($trade);
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(related: Company::class);
    }

    public function symbol(): BelongsTo
    {
        return $this->belongsTo(related: Symbol::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(related: ImportBatch::class);
    }

    public function exits(): HasMany
    {
        return $this->hasMany(related: TradeExit::class)->ordered();
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(related: TradeAdjustment::class)->ordered();
    }

    public function stopLossAdjustments(): HasMany
    {
        return $this->adjustments()->stopLoss();
    }

    public function takeProfitAdjustments(): HasMany
    {
        return $this->adjustments()->takeProfit();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(related: Tag::class, table: 'trade_tag')->withTimestamps();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(related: TradeAttachment::class)->ordered();
    }

    public function emotions(): BelongsToMany
    {
        return $this->belongsToMany(related: Emotion::class, table: 'trade_emotions')
            ->using(TradeEmotion::class)
            ->withPivot('phase')
            ->withTimestamps();
    }

    public function emotionsBefore(): BelongsToMany
    {
        return $this->emotions()->wherePivot(column: 'phase', value: TradeEmotionPhase::Before->value);
    }

    public function emotionsAfter(): BelongsToMany
    {
        return $this->emotions()->wherePivot(column: 'phase', value: TradeEmotionPhase::After->value);
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'direction'           => Direction::class,
            'order_type'          => OrderType::class,
            'status'              => TradeStatus::class,
            'lot_size'            => Numbers::amountCast(),
            'entry_price'         => Numbers::amountCast(),
            'initial_stop_loss'   => Numbers::amountCast(),
            'initial_take_profit' => Numbers::amountCast(),
            'current_stop_loss'   => Numbers::amountCast(),
            'current_take_profit' => Numbers::amountCast(),
            'risk_amount'         => Numbers::amountCast(),
            'risk_percent'        => Numbers::percentCast(),
            'balance_at_entry'    => Numbers::amountCast(),
            'gross_pnl'           => Numbers::amountCast(),
            'net_pnl'             => Numbers::amountCast(),
            'pnl_percent'         => Numbers::percentCast(),
            'planned_rr'          => Numbers::percentCast(),
            'r_multiple'          => Numbers::percentCast(),
            'conversion_rate'     => Numbers::amountCast(),
            'commission'          => Numbers::amountCast(),
            'swap'                => Numbers::amountCast(),
            'average_exit_price'  => Numbers::amountCast(),
            'exited_lots'         => Numbers::amountCast(),
            'mae_price'           => Numbers::amountCast(),
            'mfe_price'           => Numbers::amountCast(),
            'source'              => TradeSource::class,
        ];
    }

    protected function getLotSizePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->lot_size);
    }

    protected function getEntryPricePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->entry_price);
    }

    protected function getInitialStopLossPrettifiedAttribute(): string|null
    {
        return $this->initial_stop_loss === null ? null : numberFormat(number: $this->initial_stop_loss);
    }

    protected function getInitialTakeProfitPrettifiedAttribute(): string|null
    {
        return $this->initial_take_profit === null ? null : numberFormat(number: $this->initial_take_profit);
    }

    protected function getCurrentStopLossPrettifiedAttribute(): string|null
    {
        return $this->current_stop_loss === null ? null : numberFormat(number: $this->current_stop_loss);
    }

    protected function getCurrentTakeProfitPrettifiedAttribute(): string|null
    {
        return $this->current_take_profit === null ? null : numberFormat(number: $this->current_take_profit);
    }

    protected function getRiskAmountPrettifiedAttribute(): string|null
    {
        return $this->risk_amount === null ? null : numberFormat(number: $this->risk_amount);
    }

    protected function getRiskPercentPrettifiedAttribute(): string
    {
        return $this->risk_percent === null ? '—' : numberFormat(number: $this->risk_percent) . '%';
    }

    protected function getBalanceAtEntryPrettifiedAttribute(): string|null
    {
        return $this->balance_at_entry === null ? null : numberFormat(number: $this->balance_at_entry);
    }

    protected function getGrossPnlPrettifiedAttribute(): string|null
    {
        return $this->gross_pnl === null ? null : numberFormat(number: $this->gross_pnl);
    }

    protected function getNetPnlPrettifiedAttribute(): string|null
    {
        return $this->net_pnl === null ? null : numberFormat(number: $this->net_pnl);
    }

    protected function getPnlPercentPrettifiedAttribute(): string
    {
        return $this->pnl_percent === null ? '—' : numberFormat(number: $this->pnl_percent) . '%';
    }

    protected function getPlannedRrPrettifiedAttribute(): string|null
    {
        return $this->planned_rr === null ? null : numberFormat(number: $this->planned_rr);
    }

    protected function getConversionRatePrettifiedAttribute(): string
    {
        return numberFormat(number: $this->conversion_rate);
    }

    protected function getCommissionPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->commission);
    }

    protected function getSwapPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->swap);
    }

    protected function getNetPnlInfoAttribute(): array
    {
        $pnl = $this->net_pnl;

        return [
            'value'      => $pnl,
            'prettified' => $this->net_pnl_prettified,
            'tone'       => $pnl !== null && greaterThan($pnl, 0) ? 'text-positive' : ($pnl !== null && lessThan($pnl, 0) ? 'text-negative' : 'text-muted'),
            'sign'       => $pnl !== null && greaterThan($pnl, 0) ? '+' : '',
            'label'      => $pnl !== null ? $this->net_pnl_prettified : '—',
        ];
    }

    protected function getRMultiplePrettifiedAttribute(): string|null
    {
        return $this->r_multiple === null ? null : numberFormat(number: $this->r_multiple);
    }

    protected function getPnlPercentInfoAttribute(): array
    {
        $p = $this->pnl_percent;

        return [
            'value'      => $p,
            'prettified' => $this->pnl_percent_prettified,
            'tone'       => $p !== null && greaterThan($p, 0) ? 'text-positive' : ($p !== null && lessThan($p, 0) ? 'text-negative' : 'text-muted'),
            'sign'       => $p !== null && greaterThan($p, 0) ? '+' : '',
            'label'      => $p !== null ? (greaterThan($p, 0) ? '+' : '') . $this->pnl_percent_prettified : '—',
        ];
    }

    protected function getRMultipleInfoAttribute(): array
    {
        $r = $this->r_multiple;

        return [
            'value'      => $r,
            'prettified' => $this->r_multiple_prettified,
            'tone'       => $r !== null && greaterThan($r, 0) ? 'text-positive' : ($r !== null && lessThan($r, 0) ? 'text-negative' : 'text-muted'),
            'sign'       => $r !== null && greaterThan($r, 0) ? '+' : '',
            'label'      => $r !== null ? ($r !== null && greaterThan($r, 0) ? '+' : '') . $this->r_multiple_prettified . 'R' : '—',
        ];
    }

    protected function getAverageExitPricePrettifiedAttribute(): string|null
    {
        return $this->average_exit_price === null ? null : numberFormat(number: $this->average_exit_price);
    }

    protected function getExitedLotsPrettifiedAttribute(): string
    {
        return numberFormat(number: $this->exited_lots);
    }

    protected function getMaePricePrettifiedAttribute(): string|null
    {
        return $this->mae_price === null ? null : numberFormat(number: $this->mae_price);
    }

    protected function getMfePricePrettifiedAttribute(): string|null
    {
        return $this->mfe_price === null ? null : numberFormat(number: $this->mfe_price);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function forAccount(Builder $query, int|float|null $accountId = null): void
    {
        if ($accountId !== null) {
            $query->where(column: $this->qualifyColumn(column: 'account_id'), value: $accountId);
        }
    }

    #[Scope]
    public function forSymbol(Builder $query, int|float|null $symbolId = null): void
    {
        if ($symbolId !== null) {
            $query->where(column: $this->qualifyColumn(column: 'symbol_id'), value: $symbolId);
        }
    }

    #[Scope]
    public function withDirection(Builder $query, Direction|string|null $direction = null): void
    {
        if ($direction !== null) {
            $query->where(column: $this->qualifyColumn(column: 'direction'), value: $direction instanceof Direction ? $direction->value : $direction);
        }
    }

    #[Scope]
    public function withOrderType(Builder $query, OrderType|string|null $orderType = null): void
    {
        if ($orderType !== null) {
            $query->where(column: $this->qualifyColumn(column: 'order_type'), value: $orderType instanceof OrderType ? $orderType->value : $orderType);
        }
    }

    #[Scope]
    public function withStatus(Builder $query, TradeStatus|string|null $status = null): void
    {
        if ($status !== null) {
            $query->where(column: $this->qualifyColumn(column: 'status'), value: $status instanceof TradeStatus ? $status->value : $status);
        }
    }

    #[Scope]
    public function open(Builder $query): void
    {
        $this->withStatus(query: $query, status: TradeStatus::Open);
    }

    #[Scope]
    public function closed(Builder $query): void
    {
        $this->withStatus(query: $query, status: TradeStatus::Closed);
    }

    #[Scope]
    public function openedBetween(Builder $query, string|null $from = null, string|null $to = null): void
    {
        if ($from !== null) {

            $query->where(
                column: $query->qualifyColumn(column: 'opened_at'),
                operator: '>=',
                value: $from
            );
        }

        if ($to !== null) {

            $query->where(
                column: $query->qualifyColumn(column: 'opened_at'),
                operator: '<',
                value: $to
            );
        }
    }

    #[Scope]
    public function orderedByOpened(Builder $query): void
    {
        $query->orderByDesc(column: $query->qualifyColumn(column: 'opened_at'))->orderByDesc(column: $query->qualifyColumn(column: 'id'));
    }

    #[Scope]
    public function closedBefore(Builder $query, string|null $at): void
    {
        if ($at !== null) {
            $query->where(column: $query->qualifyColumn(column: 'closed_at'), operator: '<', value: $at);
        }
    }

    #[Scope]
    public function closedBetween(Builder $query, string|null $from, string|null $to): void
    {
        if ($from !== null) {
            $query->where(column: $query->qualifyColumn(column: 'closed_at'), operator: '>=', value: $from);
        }

        if ($to !== null) {
            $query->where(column: $query->qualifyColumn(column: 'closed_at'), operator: '<', value: $to);
        }
    }

    #[Scope]
    public function search(Builder $query, int|float|string|null $search = null): void
    {
        if (filled($search)) {

            $query->where(function (Builder $query) use ($search): void {

                $query
                    ->where(
                        column: $query->qualifyColumn(column: 'notes'),
                        operator: 'like',
                        value: '%' . $search . '%'
                    )
                    ->orWhereHas(
                        relation: 'tags',
                        callback: fn(Builder $tagQuery) => $tagQuery
                            ->where(
                                column: $tagQuery->qualifyColumn(column: 'name'),
                                operator: 'like',
                                value: '%' . $search . '%'
                            )
                    );
            });
        }
    }

    /**
     * @param  list<string>  $externalIds
     */
    #[Scope]
    public function withSourceAndExternalIds(Builder $query, TradeSource|string $source, array $externalIds): void
    {
        $query
            ->where(
                column: $this->qualifyColumn(column: 'source'),
                value: $source instanceof TradeSource ? $source->value : $source,
            )
            ->whereIn(
                column: $this->qualifyColumn(column: 'external_id'),
                values: $externalIds,
            );
    }

    #[Scope]
    public function forTag(Builder $query, int|null $tagId): void
    {
        if ($tagId !== null) {
            $query->whereHas(relation: 'tags', callback: fn(Builder $tagQuery) => $tagQuery->whereKey(id: $tagId));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function remainingLots(): string
    {
        $remaining = subtract($this->lot_size, $this->exited_lots);

        return lessThan($remaining, 0) ? '0' : $remaining;
    }

    public function isWin(): bool
    {
        return $this->net_pnl !== null && greaterThan($this->net_pnl, 0);
    }

    public function isLoss(): bool
    {
        return $this->net_pnl !== null && lessThan($this->net_pnl, 0);
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isClosed(): bool
    {
        return $this->status->isClosed();
    }

    public function outcome(): TradeOutcome|null
    {
        if ($this->net_pnl === null) {
            return null;
        }

        return TradeOutcome::fromNetResult(comparison: match (true) {
            greaterThan($this->net_pnl, 0) => 1,
            lessThan($this->net_pnl, 0)    => -1,
            default                        => 0,
        });
    }

    public function label(): string
    {
        $symbol = $this->relationLoaded(key: 'symbol') ? $this->symbol?->name : null;

        return sprintf('%s · %s', $symbol ?? ('#' . $this->id), $this->direction->label());
    }
}
