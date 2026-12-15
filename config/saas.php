<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Super Admin Bootstrap Account
    |--------------------------------------------------------------------------
    |
    | The SaaSBootstrapSeeder creates the platform super admin from these
    | values. Set them in your local .env before running `php artisan db:seed`.
    | Never commit a real password to the repository.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],
];
