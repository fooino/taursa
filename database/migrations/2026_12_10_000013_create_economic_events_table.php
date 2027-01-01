<?php

use App\Enums\EconomicEventImpact;
use App\Enums\EconomicEventSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'economic_events', callback: function (Blueprint $table): void {

            $table->id();

            $table->string(column: 'external_id', length: 64);
            $table->enum(column: 'source', allowed: EconomicEventSource::cases());
            $table->enum(column: 'impact', allowed: EconomicEventImpact::cases())->default(value: EconomicEventImpact::High->value);

            $table->string(column: 'title', length: 255);
            $table->string(column: 'currency', length: 10);
            $table->dateTime(column: 'scheduled_at');

            $table->string(column: 'actual', length: 64)->nullable();
            $table->string(column: 'forecast', length: 64)->nullable();
            $table->string(column: 'previous', length: 64)->nullable();

            $table->string(column: 'unit', length: 30)->nullable();
            $table->json(column: 'raw')->nullable();

            $table->timestamps();

            $table->unique(columns: ['source', 'external_id']);
            $table->index(columns: 'scheduled_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'economic_events');
    }
};
