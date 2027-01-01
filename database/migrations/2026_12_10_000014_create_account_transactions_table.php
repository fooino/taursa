<?php

use App\Enums\AccountTransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Account;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'account_transactions', callback: function (Blueprint $table): void {

            $table->id();

            $table->foreignIdFor(model: Account::class)->constrained()->restrictOnDelete()->restrictOnUpdate();

            $table->enum(column: 'type', allowed: AccountTransactionType::cases());

            $table->amount(column: 'amount')->unsigned();
            $table->text(column: 'note')->nullable();

            $table->dateTime(column: 'occurred_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: ['account_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'account_transactions');
    }
};
