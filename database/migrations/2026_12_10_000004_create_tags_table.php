<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(table: 'tags', callback: function (Blueprint $table): void {
            $table->id();

            $table->string(column: 'name', length: 225)->unique();
            $table->string(column: 'color', length: 7)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(table: 'tags');
    }
};
