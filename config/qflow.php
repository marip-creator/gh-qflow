<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Local demo-account seeding
    |--------------------------------------------------------------------------
    |
    | Demo accounts are disabled by default. The DatabaseSeeder additionally
    | requires APP_ENV=local before it will call the demo-user seeder.
    |
    */
    'seed_demo_users' => (bool) env('QFLOW_SEED_DEMO_USERS', false),

    /*
    |--------------------------------------------------------------------------
    | Shared local demo password
    |--------------------------------------------------------------------------
    |
    | Set this only in the untracked local .env file. There is intentionally
    | no committed default password.
    |
    */
    'demo_password' => env('QFLOW_DEMO_PASSWORD'),
];