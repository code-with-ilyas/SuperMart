<?php

use App\Models\Branch;
use App\Models\Tenant;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function rolesTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function rolesOwner(Tenant $tenant): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Main Branch',
        'is_primary' => true,
    ]);

    TenantRole::ensureSystemRoles($tenant->id);
    $adminRole = TenantRole::where('tenant_id', $tenant->id)->where('slug', 'admin')->first();

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'role_id'           => $adminRole->id,
        'name'              => 'Account Owner',
        'email'             => 'owner-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function rolesStaff(Tenant $tenant, Branch $branch, ?TenantRole $role, string $legacyRole = 'cashier'): User
{
    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'role_id'           => $role?->id,
        'name'              => 'Staff ' . uniqid(),
        'email'             => 'staff-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => $legacyRole,
        'email_verified_at' => now(),
    ]);
}

test('owner can create a role with selected permissions', function () {
    $tenant = rolesTenant('Roles Mart');
    $owner  = rolesOwner($tenant);

    $response = $this->actingAs($owner)->post(route('team.roles.store'), [
        'name'        => 'Night Cashier',
        'permissions' => ['dashboard', 'pos'],
    ]);

    $response->assertRedirect(route('team.index'));

    $role = TenantRole::where('tenant_id', $tenant->id)->where('slug', 'night-cashier')->first();
    expect($role)->not->toBeNull();
    expect($role->permissionList())->toContain('pos');
    expect($role->permissionList())->not->toContain('reports');
    expect($role->is_system)->toBeFalse();
});

test('assigning a role to a new user works and syncs legacy role string', function () {
    $tenant = rolesTenant('Assign Mart');
    $owner  = rolesOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $role = TenantRole::create([
        'tenant_id'   => $tenant->id,
        'name'        => 'Stock Keeper',
        'slug'        => 'stock-keeper',
        'permissions' => ['dashboard', 'products', 'stocks'],
    ]);

    $response = $this->actingAs($owner)->post(route('team.users.store'), [
        'name'      => 'Stock Person',
        'email'     => 'stock-' . uniqid() . '@example.com',
        'password'  => 'secret123',
        'branch_id' => $branch->id,
        'role_id'   => $role->id,
    ]);

    $response->assertRedirect(route('team.index'));

    $user = User::where('name', 'Stock Person')->first();
    expect($user)->not->toBeNull();
    expect($user->role_id)->toBe($role->id);
    expect($user->role)->toBe('stock-keeper');
    expect($user->hasPermission('stocks'))->toBeTrue();
    expect($user->hasPermission('reports'))->toBeFalse();
});

test('user without reports permission gets 403 and sidebar hides report links', function () {
    $tenant = rolesTenant('Gate Mart');
    $owner  = rolesOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $cashierRole = TenantRole::where('tenant_id', $tenant->id)->where('slug', 'cashier')->first();
    $cashier     = rolesStaff($tenant, $branch, $cashierRole);

    // Reports route is blocked
    $this->actingAs($cashier)->get(route('reports.sales'))->assertForbidden();

    // POS works and sidebar hides the Reports section
    $response = $this->actingAs($cashier)->get(route('pos.index'));
    $response->assertOk();
    $response->assertDontSee('Sales Report');
    $response->assertDontSee('Profit Report');
});

test('legacy cashier without role_id keeps dashboard pos customers access only', function () {
    $tenant = rolesTenant('Legacy Mart');
    $owner  = rolesOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $legacyCashier = rolesStaff($tenant, $branch, null, 'cashier');

    expect($legacyCashier->hasPermission('pos'))->toBeTrue();
    expect($legacyCashier->hasPermission('customers'))->toBeTrue();
    expect($legacyCashier->hasPermission('reports'))->toBeFalse();
    expect($legacyCashier->hasPermission('team'))->toBeFalse();

    $this->actingAs($legacyCashier)->get(route('pos.index'))->assertOk();
    $this->actingAs($legacyCashier)->get(route('reports.sales'))->assertForbidden();
    $this->actingAs($legacyCashier)->get(route('team.index'))->assertForbidden();
});

test('manager without team permission cannot open team page', function () {
    $tenant = rolesTenant('Manager Mart');
    $owner  = rolesOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $managerRole = TenantRole::where('tenant_id', $tenant->id)->where('slug', 'manager')->first();
    $manager     = rolesStaff($tenant, $branch, $managerRole, 'manager');

    expect($manager->hasPermission('reports'))->toBeTrue();
    expect($manager->hasPermission('team'))->toBeFalse();

    $this->actingAs($manager)->get(route('reports.sales'))->assertOk();
    $this->actingAs($manager)->get(route('team.index'))->assertForbidden();
});

test('role with users assigned cannot be deleted', function () {
    $tenant = rolesTenant('Delete Mart');
    $owner  = rolesOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $role = TenantRole::create([
        'tenant_id'   => $tenant->id,
        'name'        => 'Helper',
        'slug'        => 'helper',
        'permissions' => ['dashboard'],
    ]);
    rolesStaff($tenant, $branch, $role, 'helper');

    $response = $this->actingAs($owner)->delete(route('team.roles.destroy', $role));
    $response->assertSessionHasErrors('role');

    expect(TenantRole::whereKey($role->id)->exists())->toBeTrue();
});

test('admin system role cannot be edited or deleted', function () {
    $tenant = rolesTenant('Admin Guard Mart');
    $owner  = rolesOwner($tenant);

    $adminRole = TenantRole::where('tenant_id', $tenant->id)->where('slug', 'admin')->first();

    $this->actingAs($owner)
        ->patch(route('team.roles.update', $adminRole), ['name' => 'Hacked', 'permissions' => ['dashboard']])
        ->assertSessionHasErrors('role');

    $this->actingAs($owner)
        ->delete(route('team.roles.destroy', $adminRole))
        ->assertSessionHasErrors('role');

    expect($adminRole->fresh()->name)->toBe('Admin');
});

test('cross tenant role assignment is blocked', function () {
    $tenantA = rolesTenant('Tenant A Mart');
    $ownerA  = rolesOwner($tenantA);
    $branchA = Branch::where('tenant_id', $tenantA->id)->first();

    $tenantB = rolesTenant('Tenant B Mart');
    rolesOwner($tenantB);
    $roleB = TenantRole::where('tenant_id', $tenantB->id)->where('slug', 'manager')->first();

    $response = $this->actingAs($ownerA)->post(route('team.users.store'), [
        'name'      => 'Sneaky User',
        'email'     => 'sneaky-' . uniqid() . '@example.com',
        'password'  => 'secret123',
        'branch_id' => $branchA->id,
        'role_id'   => $roleB->id,
    ]);

    $response->assertNotFound();
    expect(User::where('name', 'Sneaky User')->exists())->toBeFalse();
});

test('owner cannot demote the last admin', function () {
    $tenant = rolesTenant('Last Admin Mart');
    $owner  = rolesOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $cashierRole = TenantRole::where('tenant_id', $tenant->id)->where('slug', 'cashier')->first();

    $response = $this->actingAs($owner)->patch(route('team.users.update', $owner), [
        'name'      => $owner->name,
        'branch_id' => $branch->id,
        'role_id'   => $cashierRole->id,
    ]);

    $response->assertSessionHasErrors('role_id');
    expect($owner->fresh()->isAdmin())->toBeTrue();
});
