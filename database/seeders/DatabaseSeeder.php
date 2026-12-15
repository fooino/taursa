<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the single user and the default instrument library.
     */
    public function run(): void
    {
        $this->call(class: [
            UserSeeder::class,
            CompanySeeder::class,
            SymbolSeeder::class,
            EmotionSeeder::class,
        ]);
    }
}
