<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Tenant;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function skuSetup(): array
{
    $tenant = Tenant::create(['name' => 'SKU Mart', 'slug' => 'sku-' . uniqid(), 'is_active' => true]);
    TenantRole::ensureSystemRoles($tenant->id);
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main', 'is_primary' => true]);
    $admin = User::create([
        'tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'name' => 'Admin',
        'email' => 'sku-' . uniqid() . '@example.com', 'password' => Hash::make('secret123'),
        'role' => 'admin', 'email_verified_at' => now(),
    ]);
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'G' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id; $category->save();
    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id; $unit->save();

    return [$tenant, $admin, $category, $unit];
}

test('blank sku auto generates 001 then 002 and expiry defaults on in form', function () {
    [$tenant, $admin, $category, $unit] = skuSetup();
    $base = ['category_id' => $category->id, 'unit_id' => $unit->id, 'price' => 100, 'status' => 1, 'expiry_applicable' => 1];

    $this->actingAs($admin)->post(route('products.store'), $base + ['name' => 'First', 'sku' => ''])
        ->assertRedirect(route('products.index'));
    $this->actingAs($admin)->post(route('products.store'), $base + ['name' => 'Second'])
        ->assertRedirect(route('products.index'));

    $products = Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->orderBy('id')->get();
    expect($products->pluck('sku')->all())->toBe(['001', '002'])
        ->and($products->pluck('barcode')->all())->toBe(['001', '002'])
        ->and($products->every(fn ($p) => (bool) $p->expiry_applicable))->toBeTrue();

    $create = file_get_contents(resource_path('views/products/create.blade.php'));
    expect($create)->toContain("old('expiry_applicable', 1)")
        ->not->toContain('name="barcode"');
    foreach (['index', 'create', 'edit'] as $view) {
        expect(strtolower(file_get_contents(resource_path("views/products/{$view}.blade.php"))))
            ->not->toContain('barcode');
    }
});

test('auto sku continues after highest numeric sku', function () {
    [$tenant, $admin, $category, $unit] = skuSetup();
    $existing = new Product(['name' => 'Old', 'sku' => '009', 'category_id' => $category->id,
        'unit_id' => $unit->id, 'price' => 50, 'selling_price' => 50, 'status' => 1]);
    $existing->tenant_id = $tenant->id; $existing->save();

    $this->actingAs($admin)->post(route('products.store'), [
        'name' => 'Next', 'sku' => '', 'category_id' => $category->id,
        'unit_id' => $unit->id, 'price' => 60, 'status' => 1, 'expiry_applicable' => 0,
    ])->assertRedirect(route('products.index'));

    expect(Product::withoutGlobalScopes()->where('name', 'Next')->value('sku'))->toBe('010');
});
