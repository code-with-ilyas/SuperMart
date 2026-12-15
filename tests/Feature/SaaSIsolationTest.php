<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    config([
        'saas.super_admin.email' => 'superadmin@example.com',
        'saas.super_admin.password' => 'test-super-admin-password',
    ]);

    $this->seed(DatabaseSeeder::class);
});

test('super admin can access admin dashboard and is blocked from client erp', function () {
    $superAdmin = User::where('email', 'superadmin@example.com')->first();
    expect($superAdmin)->not->toBeNull();
    expect($superAdmin->isSuperAdmin())->toBeTrue();

    $this->actingAs($superAdmin)->get('/admin/dashboard')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/tenants')->assertOk();
    $this->actingAs($superAdmin)->get('/admin/settings')->assertOk();
    $this->actingAs($superAdmin)->get('/dashboard')->assertForbidden();
    $this->actingAs($superAdmin)->get('/pos')->assertForbidden();
});

test('client admin cannot access super admin routes', function () {
    $clientAdmin = User::where('email', 'admin@supermart.com')->first();
    expect($clientAdmin)->not->toBeNull();

    $this->actingAs($clientAdmin)->get('/dashboard')->assertOk();
    $this->actingAs($clientAdmin)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($clientAdmin)->get('/admin/tenants')->assertForbidden();
    $this->actingAs($clientAdmin)->get('/admin/settings')->assertForbidden();
});

test('suspended tenant is blocked with suspended notice', function () {
    $tenant = Tenant::create([
        'name'      => 'Suspended Mart',
        'slug'      => 'suspended-mart-' . uniqid(),
        'is_active' => false,
    ]);
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main', 'is_primary' => true]);
    $user = User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Test Owner',
        'email'             => 'suspended-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertForbidden()
        ->assertSee('Workspace Access Paused');

    $user->delete();
    $tenant->delete();
});

test('public white-label home and client slug render cleanly', function () {
    $this->get('/')->assertOk();
    $this->get('/?client=icc-2-mart')->assertOk();
});
