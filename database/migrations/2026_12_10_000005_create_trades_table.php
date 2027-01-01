<?php

use App\Enums\Direction;
use App\Enums\OrderType;
use App\Enums\TradeSource;
use App\Enums\TradeStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Account;
use App\Models\Company;
use App\Models\ImportBatch;
use App\Models\Symbol;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'trades', callback: function (Blueprint $table): void {

            $table->id();

            $table->foreignIdFor(model: Account::class)->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: Company::class)->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: Symbol::class)->constrained()->restrictOnDelete()->restrictOnUpdate();
            $table->foreignIdFor(model: ImportBatch::class)->nullable()->constrained()->nullOnDelete()->restrictOnUpdate();

            $table->enum(column: 'direction', allowed: Direction::cases());
            $table->enum(column: 'order_type', allowed: OrderType::cases());
            $table->enum(column: 'status', allowed: TradeStatus::cases());

            $table->dateTime(column: 'opened_at')->nullable();
            $table->dateTime(column: 'closed_at')->nullable();

            $table->amount(column: 'lot_size')->unsigned();
            $table->amount(column: 'entry_price')->unsigned();

            $table->amount(column: 'initial_stop_loss')->nullable()->unsigned();
            $table->amount(column: 'initial_take_profit')->nullable()->unsigned();

            $table->amount(column: 'current_stop_loss')->nullable()->unsigned();
            $table->amount(column: 'current_take_profit')->nullable()->unsigned();

            $table->amount(column: 'risk_amount')->nullable()->unsigned();
            $table->percent(column: 'risk_percent')->nullable()->unsigned();

            $table->amount(column: 'balance_at_entry')->nullable()->unsigned();
            $table->amount(column: 'gross_pnl')->nullable(); // Realised gross P&L summed over all exits: (exit − entry) × direction sign × contract size × conversion rate × exit lots. Excludes commission and swap.
            $table->amount(column: 'net_pnl')->nullable(); // Final realised P&L: gross_pnl − (commission + signed swap). This is the amount credited (or debited) from the account balance once the trade is closed.
            $table->percent(column: 'pnl_percent')->nullable(); // Net P&L as a percentage of the account balance at entry: net_pnl × 100 / balance_at_entry. Set only when the trade has at least one exit and a positive balance at entry.

            $table->percent(column: 'planned_rr')->nullable()->unsigned(); // Planned reward-to-risk ratio: |take profit − entry| / |entry − stop loss|, stored when the trade is logged. Null when no initial take profit is planned.
            $table->percent(column: 'r_multiple')->nullable(); // Net P&L expressed in initial risk units: net_pnl / risk_amount. +1R means the profit equals the amount risked; null when the initial risk is zero or unavailable.

            $table->amount(column: 'conversion_rate')->default(value: 1)->unsigned(); // Multiplier that converts price moves from the symbol quote currency into the account currency. Use 1 when both currencies match; applied to both P&L and risk sizing.
            $table->amount(column: 'commission')->default(value: 0)->unsigned();
            $table->amount(column: 'swap')->default(value: 0);

            $table->amount(column: 'average_exit_price')->nullable()->unsigned(); // Volume-weighted average price across every exit: Σ(exit price × exit lots) / exited_lots. Null until at least one exit has been recorded.

            $table->amount(column: 'exited_lots')->default(value: 0)->unsigned(); // Sum of lot sizes across all exits. Reaching lot_size closes the trade; a lower value means the position is still partially open.

            $table->amount(column: 'mae_price')->nullable()->unsigned(); // Maximum Adverse Excursion: the worst price reached against the position after entry. Stored as a raw price and displayed as an R multiple based on the initial stop distance.
            $table->amount(column: 'mfe_price')->nullable()->unsigned(); // Maximum Favorable Excursion: the best price reached in favor of the position after entry. Stored as a raw price and displayed as an R multiple based on the initial stop distance.

            $table->dateTime(column: 'became_risk_free_at')->nullable();

            $table->text(column: 'notes')->nullable();

            $table->enum(column: 'source', allowed: TradeSource::cases())->default(value: TradeSource::Manual->value);
            $table->string(column: 'external_id', length: 64)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: ['account_id', 'direction']);
            $table->index(columns: ['account_id', 'order_type']);
            $table->index(columns: ['account_id', 'status']);
            $table->index(columns: ['symbol_id', 'status']);
            $table->index(columns: 'opened_at');
            $table->index(columns: 'closed_at');
            $table->unique(columns: ['source', 'external_id'], name: 'trades_source_external_id_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'trades');
    }
};
