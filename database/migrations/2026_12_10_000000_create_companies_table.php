<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'companies', callback: function (Blueprint $table): void {
            $table->id();

            $table->string(column: 'name', length: 100);
            $table->string(column: 'unique_name')->unique();

            $table->timestamps();
            $table->softDeletes();

            $table->index(columns: 'name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'companies');
    }
};
