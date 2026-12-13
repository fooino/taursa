<?php

use App\Enums\AccountType;
use App\Models\Company;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'accounts', callback: function (Blueprint $table): void {

            $table->id();

            $table->foreignIdFor(model: Company::class)->constrained()->restrictOnDelete()->restrictOnUpdate();

            $table->string(column: 'client_id')->unique();
            $table->string(column: 'name');

            $table->enum(column: 'type', allowed: AccountType::cases())->default(value: AccountType::Demo->value);

            $table->amount(column: 'balance')->unsigned();
            $table->amount(column: 'current_balance')->default(value: 0)->unsigned();

            $table->percent(column: 'max_drawdown_percent')->nullable()->unsigned();
            $table->amount(column: 'max_drawdown_amount')->nullable()->unsigned();

            $table->percent(column: 'daily_max_drawdown_percent')->nullable()->unsigned();
            $table->amount(column: 'daily_max_drawdown_amount')->nullable()->unsigned();

            $table->percent(column: 'target_percent')->nullable()->unsigned();
            $table->amount(column: 'target_amount')->nullable()->unsigned();

            $table->amount(column: 'daily_start_balance')->nullable()->unsigned();
            $table->date(column: 'drawdowns_calculated_on')->nullable();

            $table->unsignedBigInteger(column: 'priority')->default(value: 0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: 'name');
            $table->index(columns: 'priority');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'accounts');
    }
};
