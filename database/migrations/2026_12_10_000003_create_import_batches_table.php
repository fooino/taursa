<?php

use App\Enums\ImportStatus;
use App\Enums\TradeSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Account;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'import_batches', callback: function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(model: Account::class)->nullable()->constrained()->nullOnDelete()->restrictOnUpdate();
            $table->enum(column: 'source', allowed: TradeSource::cases());
            $table->string(column: 'original_filename', length: 255);
            $table->enum(column: 'status', allowed: ImportStatus::cases())->default(value: ImportStatus::Pending->value);
            $table->decimal(column: 'statement_utc_offset', total: 4, places: 2)->nullable();
            $table->dateTime(column: 'statement_from')->nullable();
            $table->dateTime(column: 'statement_to')->nullable();

            $table->unsignedInteger(column: 'imported_count')->default(value: 0);
            $table->unsignedInteger(column: 'updated_count')->default(value: 0);
            $table->unsignedInteger(column: 'skipped_count')->default(value: 0);
            $table->text(column: 'error_message')->nullable();
            $table->json(column: 'meta')->nullable();

            $table->timestamps();

            $table->index(columns: ['source', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'import_batches');
    }
};
