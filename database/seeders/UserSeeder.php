<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts with a well-known password must never be created
        // outside local development / tests.
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('UserSeeder skipped: demo accounts are only created in local/testing environments.');

            return;
        }

        // ----- Admin User -----
        User::updateOrCreate(
            ['email' => 'admin@supermart.com'],
            [
                'name'              => 'Admin',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'email_verified_at' => now(), // so admin bypasses 'verified' middleware
            ]
        );

        // ----- Cashier User -----
        User::updateOrCreate(
            ['email' => 'cashier@supermart.com'],
            [
                'name'              => 'Cashier',
                'password'          => Hash::make('password'),
                'role'              => 'cashier',
                'email_verified_at' => now(), // so cashier bypasses 'verified' middleware
            ]
        );
    }
}