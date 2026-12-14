<?php

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function brandingSuperAdmin(): User
{
    return User::create([
        'name'              => 'Super Admin',
        'email'             => 'super-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'super_admin',
        'email_verified_at' => now(),
    ]);
}

function brandingTenant(string $name, array $tenantAttributes = []): Tenant
{
    return Tenant::create(array_merge([
        'name'      => $name,
        'slug'      => \Illuminate\Support\Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ], $tenantAttributes));
}

function brandingTenantUser(Tenant $tenant, string $branchName = 'Main Branch'): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => $branchName,
        'is_primary' => true,
    ]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Tenant Owner',
        'email'             => 'owner-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

test('super admin creating an account seeds its name and address as branding', function () {
    $superAdmin = brandingSuperAdmin();

    $response = $this->actingAs($superAdmin)->post(route('admin.tenants.store'), [
        'name'              => 'Fresh Daily Mart',
        'owner_name'        => 'Ali Raza',
        'branch_name'       => 'Main Branch',
        'email'             => 'fresh-' . uniqid() . '@example.com',
        'phone'             => '0300-1234567',
        'address'           => '12 Main Bazaar, Lahore',
        'password'          => 'secret123',
        'mode'              => 'single',
        'subscription_type' => 'lifetime',
    ]);

    $response->assertRedirect(route('admin.tenants.index'));

    $tenant = Tenant::where('name', 'Fresh Daily Mart')->first();
    expect($tenant)->not->toBeNull();

    $settings = SiteSetting::where('tenant_id', $tenant->id)->pluck('value', 'key');
    expect($settings['brand_name'])->toBe('Fresh Daily Mart');
    expect($settings['support_address'])->toBe('12 Main Bazaar, Lahore');
    expect($settings['support_phone'])->toBe('0300-1234567');

    $brand = SiteSetting::brandContext($tenant->id);
    expect($brand['full_name'])->toBe('Fresh Daily Mart');
    expect($brand['address'])->toBe('12 Main Bazaar, Lahore');
});

test('tenant without branding rows still shows its own account name, never the global default', function () {
    // Global defaults exist (as seeded in production).
    SiteSetting::setForTenant(null, [
        'brand_name'      => 'ICC 2',
        'brand_accent'    => 'Mart',
        'support_address' => 'Main Commercial Market, Pakistan',
    ]);

    $tenant = brandingTenant('City Super Store', [
        'phone' => '0321-7654321',
        'email' => 'city@example.com',
    ]);

    $brand = SiteSetting::brandContext($tenant->id);

    expect($brand['full_name'])->toBe('City Super Store');
    expect($brand['name'])->not->toContain('ICC 2');
    expect($brand['phone'])->toBe('0321-7654321');
    expect($brand['email'])->toBe('city@example.com');
    expect($brand['address'])->toBe('');
    expect($brand['logo_url'])->toBeNull();
});

test('pos receipt print shows only the owning tenant name', function () {
    $tenantA = brandingTenant('Alpha Mart');
    SiteSetting::setForTenant($tenantA->id, [
        'brand_name'      => 'Alpha Mart',
        'support_address' => 'Alpha Road 1',
    ]);
    $userA = brandingTenantUser($tenantA, 'Alpha Main Branch');

    $tenantB = brandingTenant('Beta Mart');
    SiteSetting::setForTenant($tenantB->id, [
        'brand_name'      => 'Beta Mart',
        'support_address' => 'Beta Road 9',
    ]);
    brandingTenantUser($tenantB);

    $category = ProductCategory::forceCreate([
        'tenant_id' => $tenantA->id, 'name' => 'Grocery', 'code' => 'GRC-' . uniqid(),
    ]);
    $unit = ProductUnit::forceCreate([
        'tenant_id' => $tenantA->id, 'name' => 'Piece', 'short' => 'pc',
    ]);
    $product = Product::forceCreate([
        'tenant_id'   => $tenantA->id,
        'name'        => 'Test Item',
        'sku'         => 'SKU-' . uniqid(),
        'category_id' => $category->id,
        'unit_id'     => $unit->id,
        'price'       => 100,
    ]);

    $order = new Order();
    $order->forceFill([
        'tenant_id'    => $tenantA->id,
        'user_id'      => $userA->id,
        'total_amount' => 100,
        'paid_amount'  => 100,
        'payment_type' => 'cash',
        'order_date'   => now(),
    ])->save();

    OrderItem::forceCreate([
        'tenant_id'  => $tenantA->id,
        'order_id'   => $order->id,
        'product_id' => $product->id,
        'quantity'   => 1,
        'price'      => 100,
        'total'      => 100,
    ]);

    $response = $this->actingAs($userA)->get(route('pos.print', $order->id));

    $response->assertOk();
    $response->assertSee('Alpha Mart');
    $response->assertSee('Alpha Road 1');
    $response->assertSee('Alpha Main Branch');
    $response->assertDontSee('Beta Mart');
    $response->assertDontSee('Beta Road 9');
    $response->assertDontSee('ICC 2');
});

test('renaming a tenant in super admin syncs the branding name', function () {
    $superAdmin = brandingSuperAdmin();
    $tenant = brandingTenant('Old Name Mart');
    SiteSetting::setForTenant($tenant->id, ['brand_name' => 'Old Name Mart']);
    $oldSlug = $tenant->slug;

    $response = $this->actingAs($superAdmin)->patch(route('admin.tenants.update', $tenant), [
        'name'       => 'New Name Mart',
        'owner_name' => 'New Owner',
        'phone'      => '0333-9998888',
        'address'    => 'New Address 5',
    ]);

    $response->assertRedirect();

    $tenant->refresh();
    expect($tenant->name)->toBe('New Name Mart');
    expect($tenant->slug)->toBe($oldSlug);

    $settings = SiteSetting::where('tenant_id', $tenant->id)->pluck('value', 'key');
    expect($settings['brand_name'])->toBe('New Name Mart');
    expect($settings['support_address'])->toBe('New Address 5');
    expect(SiteSetting::brandContext($tenant->id)['full_name'])->toBe('New Name Mart');
});

test('one tenant branding never leaks into another tenant context', function () {
    $tenantA = brandingTenant('Alpha Mart');
    SiteSetting::setForTenant($tenantA->id, [
        'brand_name'      => 'Alpha Mart',
        'support_address' => 'Alpha Road 1',
        'support_phone'   => '0300-1111111',
    ]);

    $tenantB = brandingTenant('Beta Mart', ['phone' => '0300-2222222']);

    $brandB = SiteSetting::brandContext($tenantB->id);
    expect($brandB['full_name'])->toBe('Beta Mart');
    expect($brandB['address'])->toBe('');
    expect($brandB['phone'])->toBe('0300-2222222');

    $brandA = SiteSetting::brandContext($tenantA->id);
    expect($brandA['full_name'])->toBe('Alpha Mart');
    expect($brandA['address'])->toBe('Alpha Road 1');
});

test('super admin tenants page renders with account branding forms', function () {
    $superAdmin = brandingSuperAdmin();
    brandingTenant('Render Mart');

    $this->actingAs($superAdmin)
        ->get(route('admin.tenants.index'))
        ->assertOk()
        ->assertSee('Render Mart')
        ->assertSee('Account Details');
});
