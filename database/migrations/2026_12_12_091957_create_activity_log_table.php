<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'activity_log', callback: function (Blueprint $table) {

            $table->id();

            $table->string(column: 'log_name')->nullable()->index();
            $table->text(column: 'description');

            $table->string(column: 'event')->nullable();

            $table->nullableMorphs(name: 'subject', indexName: 'subject');
            $table->nullableMorphs(name: 'causer', indexName: 'causer');

            $table->json(column: 'attribute_changes')->nullable();
            $table->json(column: 'properties')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'activity_log');
    }
};
