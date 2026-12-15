<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'emotions', callback: function (Blueprint $table): void {

            $table->id();

            $table->string(column: 'name', length: 255)->unique();
            $table->string(column: 'emoji', length: 32)->nullable();
            $table->string(column: 'color', length: 7)->nullable();
            $table->boolean(column: 'is_active')->default(value: true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'emotions');
    }
};
