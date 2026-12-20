<?php

use App\Models\Company;
use App\Models\Symbol;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'company_symbol', callback: function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Company::class)->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignIdFor(model: Symbol::class)->constrained()->cascadeOnDelete()->cascadeOnUpdate();

            $table->amount(column: 'contract_size')->unsigned();
            $table->amount(column: 'point_size')->unsigned();

            $table->timestamps();

            $table->unique(columns: ['company_id', 'symbol_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'company_symbol');
    }
};
