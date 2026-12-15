<?php

use App\Models\User;
use Database\Seeders\UserSeeder;

test('demo users are created in the testing environment with working legacy permissions', function () {
    (new UserSeeder)->run();

    $admin = User::where('email', 'admin@supermart.com')->first();
    $cashier = User::where('email', 'cashier@supermart.com')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->isAdmin())->toBeTrue()
        ->and($admin->hasPermission('pos'))->toBeTrue()
        ->and($cashier)->not->toBeNull()
        ->and($cashier->isCashier())->toBeTrue()
        ->and($cashier->hasPermission('pos'))->toBeTrue()
        ->and($cashier->hasPermission('team'))->toBeFalse();
});

test('demo users are not created in the production environment', function () {
    app()->detectEnvironment(fn () => 'production');

    (new UserSeeder)->run();

    expect(User::whereIn('email', ['admin@supermart.com', 'cashier@supermart.com'])->exists())->toBeFalse();
});
