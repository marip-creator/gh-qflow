<?php

namespace Database\Seeders;

use App\Models\Station;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's baseline reference data.
     */
    public function run(): void
    {
        // Create the required stations without duplicating existing records.
        foreach (['Records', 'Accounting', 'Cashier'] as $stationName) {
            Station::firstOrCreate(
                ['name' => $stationName],
                ['is_active' => true]
            );
        }

        // Demo accounts are opt-in and must never be seeded outside local development.
        if (app()->environment('local') && config('qflow.seed_demo_users')) {
            $this->call(DemoUserSeeder::class);
        }
    }
}