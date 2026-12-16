<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Privacy notice contact information
    |--------------------------------------------------------------------------
    |
    | Set the official institution name and DPO/privacy contact in the local
    | .env file before any real institutional deployment. The defaults are
    | intentionally generic and must not be mistaken for an approved PIC/DPO.
    |
    */
    'privacy_controller' => env(
        'QFLOW_PRIVACY_CONTROLLER',
        'The school or institution operating this QFlow deployment'
    ),
    'privacy_contact' => env(
        'QFLOW_PRIVACY_CONTACT',
        'Contact the institution’s designated Data Protection Officer or authorized QFlow administrator through official school channels.'
    ),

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