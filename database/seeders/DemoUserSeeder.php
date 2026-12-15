<?php

namespace Database\Seeders;

use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoUserSeeder extends Seeder
{
    /**
     * Create local-only demo accounts using a password supplied in .env.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'Demo accounts may only be seeded when APP_ENV=local.'
            );
        }

        if (! config('qflow.seed_demo_users')) {
            throw new RuntimeException(
                'Set QFLOW_SEED_DEMO_USERS=true in your local .env to enable demo-account seeding.'
            );
        }

        $password = config('qflow.demo_password');

        if (! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException(
                'Set QFLOW_DEMO_PASSWORD in your local .env to a password with at least 16 characters.'
            );
        }

        $stationIds = [
            'Records' => Station::where('name', 'Records')->value('id'),
            'Accounting' => Station::where('name', 'Accounting')->value('id'),
            'Cashier' => Station::where('name', 'Cashier')->value('id'),
        ];

        foreach ($stationIds as $stationName => $stationId) {
            if (! $stationId) {
                throw new RuntimeException(
                    "The {$stationName} station is missing. Run the DatabaseSeeder first."
                );
            }
        }

        // All demo accounts share a local-only password supplied through .env.
        // Never commit that password or use these demo accounts in production.
        $hashedPassword = Hash::make($password);

        $demoUsers = [
            [
                'name' => 'System Administrator',
                'email' => 'admin@qflow.test',
                'role' => 'admin',
                'station_id' => $stationIds['Records'],
            ],
            [
                'name' => 'Records Staff',
                'email' => 'records@qflow.test',
                'role' => 'records',
                'station_id' => $stationIds['Records'],
            ],
            [
                'name' => 'Accounting Staff',
                'email' => 'accounting@qflow.test',
                'role' => 'accounting',
                'station_id' => $stationIds['Accounting'],
            ],
            [
                'name' => 'Cashier Staff',
                'email' => 'cashier@qflow.test',
                'role' => 'cashier',
                'station_id' => $stationIds['Cashier'],
            ],
            [
                'name' => 'Student Test',
                'email' => 'student@qflow.test',
                'role' => 'student',
                'station_id' => null,
            ],
            [
                'name' => 'Parent Test',
                'email' => 'parent@qflow.test',
                'role' => 'parent',
                'station_id' => null,
            ],
            [
                'name' => 'Alumni Test',
                'email' => 'alumni@qflow.test',
                'role' => 'alumni',
                'station_id' => null,
            ],
            [
                'name' => 'Teacher Test',
                'email' => 'teacher@qflow.test',
                'role' => 'teacher',
                'station_id' => null,
            ],
        ];

        foreach ($demoUsers as $demoUser) {
            User::updateOrCreate(
                ['email' => $demoUser['email']],
                [
                    'name' => $demoUser['name'],
                    'password' => $hashedPassword,
                    'role' => $demoUser['role'],
                    'station_id' => $demoUser['station_id'],
                    'is_active' => true,
                ]
            );
        }
    }
}