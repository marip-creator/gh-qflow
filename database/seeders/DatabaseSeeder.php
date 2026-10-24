<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void {
        // 1. Create Stations
        DB::table('stations')->insert([
            ['name' => 'Records', 'is_active' => true],
            ['name' => 'Accounting', 'is_active' => true],
            ['name' => 'Cashier', 'is_active' => true],
        ]);

        // 2. Create Test Users
        User::create([
            'name' => 'System Administrator',
            'email' => 'admin@qflow.test',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
            'station_id' => 1,
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Records Staff',
            'email' => 'records@qflow.test',
            'password' => Hash::make('records123'),
            'role' => 'records',
            'station_id' => 1,
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Accounting Staff',
            'email' => 'accounting@qflow.test',
            'password' => Hash::make('accounting123'),
            'role' => 'accounting',
            'station_id' => 2,
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Cashier Staff',
            'email' => 'cashier@qflow.test',
            'password' => Hash::make('cashier123'),
            'role' => 'cashier',
            'station_id' => 3,
            'is_active' => true,
        ]);
    }
}
