<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Get the migration connection name.
     */
    public function getConnection(): string|null
    {
        return config('telescope.storage.database.connection');
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection(name: $this->getConnection());

        $schema->create(table: 'telescope_entries', callback: function (Blueprint $table): void {
            $table->bigIncrements(column: 'sequence');
            $table->uuid(column: 'uuid');
            $table->uuid(column: 'batch_id');
            $table->string(column: 'family_hash')->nullable();
            $table->boolean(column: 'should_display_on_index')->default(value: true);
            $table->string(column: 'type', length: 20);
            $table->longText(column: 'content');
            $table->dateTime(column: 'created_at')->nullable();

            $table->unique(columns: 'uuid');
            $table->index(columns: 'batch_id');
            $table->index(columns: 'family_hash');
            $table->index(columns: 'created_at');
            $table->index(columns: ['type', 'should_display_on_index']);
        });

        $schema->create(table: 'telescope_entries_tags', callback: function (Blueprint $table): void {
            $table->uuid(column: 'entry_uuid');
            $table->string(column: 'tag');

            $table->primary(columns: ['entry_uuid', 'tag']);
            $table->index(columns: 'tag');

            $table->foreign(columns: 'entry_uuid')
                ->references(columns: 'uuid')
                ->on(table: 'telescope_entries')
                ->cascadeOnDelete();
        });

        $schema->create(table: 'telescope_monitoring', callback: function (Blueprint $table): void {
            $table->string(column: 'tag')->primary();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection(name: $this->getConnection());

        $schema->dropIfExists(table: 'telescope_entries_tags');
        $schema->dropIfExists(table: 'telescope_entries');
        $schema->dropIfExists(table: 'telescope_monitoring');
    }
};
