<?php

use App\Models\User;
use Database\Seeders\SaaSBootstrapSeeder;
use Illuminate\Support\Facades\Hash;

test('bootstrap seeder creates the super admin from env config', function () {
    config([
        'saas.super_admin.name' => 'Platform Owner',
        'saas.super_admin.email' => 'owner@example.com',
        'saas.super_admin.password' => 'a-strong-test-password',
    ]);

    (new SaaSBootstrapSeeder)->run();

    $admin = User::where('email', 'owner@example.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->role)->toBe('super_admin')
        ->and($admin->tenant_id)->toBeNull()
        ->and($admin->branch_id)->toBeNull()
        ->and($admin->name)->toBe('Platform Owner')
        ->and(Hash::check('a-strong-test-password', $admin->password))->toBeTrue();
});

test('bootstrap seeder creates no super admin when env credentials are missing', function () {
    config([
        'saas.super_admin.email' => null,
        'saas.super_admin.password' => null,
    ]);

    (new SaaSBootstrapSeeder)->run();

    expect(User::where('role', 'super_admin')->exists())->toBeFalse();
});

test('bootstrap seeder updates the super admin password on re-run', function () {
    config([
        'saas.super_admin.email' => 'owner@example.com',
        'saas.super_admin.password' => 'first-password',
    ]);
    (new SaaSBootstrapSeeder)->run();

    config(['saas.super_admin.password' => 'second-password']);
    (new SaaSBootstrapSeeder)->run();

    $admin = User::where('email', 'owner@example.com')->first();

    expect(User::where('email', 'owner@example.com')->count())->toBe(1)
        ->and(Hash::check('second-password', $admin->password))->toBeTrue();
});
