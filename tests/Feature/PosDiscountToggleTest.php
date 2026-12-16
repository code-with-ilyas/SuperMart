<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Super Admin per-account POS Discount toggle ('pos_discount' module)
|--------------------------------------------------------------------------
| The Super Admin decides per account whether the POS bill discount
| exists at all. Default is ON for existing accounts (null module list
| = everything on; the 2026_12_20 backfill adds the module to
| explicit lists). Enforcement is server-side, not just a hidden box.
*/

function dtTenant(string $name, ?array $modules = null): Tenant
{
    return Tenant::create([
        'name'            => $name,
        'slug'            => Str::slug($name) . '-' . uniqid(),
        'is_active'       => true,
        'enabled_modules' => $modules,
    ]);
}

function dtModulesWithoutDiscount(): array
{
    return array_values(array_diff(array_keys(Tenant::AVAILABLE_MODULES), ['pos_discount']));
}

function dtCashier(Tenant $tenant): User
{
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Toggle Cashier',
        'email'             => 'dt-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function dtProduct(Tenant $tenant, float $price = 500, float $cost = 300): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => 'Toggle Milk 1L',
        'sku'           => 'SKU-' . uniqid(),
        'category_id'   => $category->id,
        'unit_id'       => $unit->id,
        'price'         => $price,
        'selling_price' => $price,
        'cost_price'    => $cost,
        'status'        => 1,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => 50, 'quantity' => 50, 'stock_type' => 'in', 'cost_per_unit' => $cost]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    $batch = new StockBatch([
        'product_id'         => $product->id,
        'stock_id'           => $stock->id,
        'batch_number'       => 'B-' . uniqid(),
        'expiry_date'        => now()->addYear(),
        'quantity'           => 50,
        'remaining_quantity' => 50,
        'cost_per_unit'      => $cost,
        'status'             => 'active',
    ]);
    $batch->tenant_id = $tenant->id;
    $batch->save();

    return $product;
}

function dtPayload(array $items, float $paid, array $discount = []): array
{
    return array_merge([
        'total'             => 0, // server recomputes; client total is never trusted
        'items'             => json_encode($items),
        'customer_id'       => null,
        'paid_amount'       => $paid,
        'remaining_balance' => 0,
        'payment_type'      => 'cash',
    ], $discount);
}

test('discount module off rejects a discounted order with 422 and creates nothing', function () {
    $tenant  = dtTenant('Toggle Off Mart', dtModulesWithoutDiscount());
    $cashier = dtCashier($tenant);
    $product = dtProduct($tenant);

    expect($tenant->discountEnabled())->toBeFalse();

    $this->actingAs($cashier)->postJson(route('pos.store'), dtPayload(
        [['id' => $product->id, 'qty' => 2]],
        900,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ))->assertStatus(422)
        ->assertJsonPath('success', false);

    expect(Order::count())->toBe(0);
});

test('discount module off still completes a normal sale without discount', function () {
    $tenant  = dtTenant('Toggle Plain Mart', dtModulesWithoutDiscount());
    $cashier = dtCashier($tenant);
    $product = dtProduct($tenant);

    $this->actingAs($cashier)->postJson(route('pos.store'), dtPayload(
        [['id' => $product->id, 'qty' => 2]],
        1000
    ))->assertOk()->assertJsonPath('discount_amount', 0);

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(1000.0)
        ->and((float) $order->discount)->toBe(0.0);
});

test('discount module explicitly on keeps the existing discount behaviour', function () {
    $tenant  = dtTenant('Toggle On Mart', array_keys(Tenant::AVAILABLE_MODULES));
    $cashier = dtCashier($tenant);
    $product = dtProduct($tenant);

    expect($tenant->discountEnabled())->toBeTrue();

    $this->actingAs($cashier)->postJson(route('pos.store'), dtPayload(
        [['id' => $product->id, 'qty' => 2]],
        900,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ))->assertOk()->assertJsonPath('discount_amount', 100);

    expect((float) Order::first()->total_amount)->toBe(900.0);
});

test('discount module off rejects a draft carrying a discount', function () {
    $tenant  = dtTenant('Toggle Draft Mart', dtModulesWithoutDiscount());
    $cashier = dtCashier($tenant);
    $product = dtProduct($tenant);

    $this->actingAs($cashier)->postJson(route('pos.draft.store'), [
        'items'          => [['id' => $product->id, 'qty' => 2, 'price' => 500]],
        'customer_id'    => null,
        'total'          => 900,
        'discount_type'  => 'percent',
        'discount_value' => 10,
    ])->assertStatus(422)->assertJsonPath('success', false);

    expect(DraftOrder::count())->toBe(0);

    // A plain draft without discount still saves.
    $this->actingAs($cashier)->postJson(route('pos.draft.store'), [
        'items'       => [['id' => $product->id, 'qty' => 2, 'price' => 500]],
        'customer_id' => null,
        'total'       => 1000,
    ])->assertOk()->assertJson(['success' => true]);
});

test('discount module off hides the discount box on the POS page, on shows it', function () {
    $offTenant  = dtTenant('Toggle Hidden Mart', dtModulesWithoutDiscount());
    $offCashier = dtCashier($offTenant);

    $this->actingAs($offCashier)->get(route('pos.index'))
        ->assertOk()
        ->assertDontSee('id="discountInput"', false)
        ->assertDontSee('Discount (Riaayat)')
        ->assertSee('POS_DISCOUNT_ENABLED = false')
        // The rest of the payment bar is still there.
        ->assertSee('id="cashReceivedInput"', false)
        ->assertSee('id="completeBtn"', false);

    $onTenant  = dtTenant('Toggle Visible Mart');
    $onCashier = dtCashier($onTenant);

    $this->actingAs($onCashier)->get(route('pos.index'))
        ->assertOk()
        ->assertSee('id="discountInput"', false)
        ->assertSee('Discount (Riaayat)')
        ->assertSee('POS_DISCOUNT_ENABLED = true');
});

test('loading a draft while discount is off does not restore its discount', function () {
    $tenant  = dtTenant('Toggle Draft Load Mart', dtModulesWithoutDiscount());
    $cashier = dtCashier($tenant);
    $product = dtProduct($tenant);

    // A draft saved before the module was switched off.
    $draft = new DraftOrder([
        'user_id'        => $cashier->id,
        'customer_id'    => null,
        'items'          => json_encode([['id' => $product->id, 'qty' => 2, 'price' => 500]]),
        'total'          => 900,
        'status'         => 'draft',
        'discount_type'  => 'percent',
        'discount_value' => 10,
    ]);
    $draft->tenant_id = $tenant->id;
    $draft->save();

    $this->actingAs($cashier)->get(route('pos.index', ['load_draft' => $draft->id]))
        ->assertOk()
        ->assertSee('POS_DISCOUNT_ENABLED = false')
        ->assertDontSee('"discount_value":10');
});

test('sale return on an old discounted bill still credits the discounted price after the module is switched off', function () {
    $tenant  = dtTenant('Toggle Return Mart');
    $cashier = dtCashier($tenant);
    $product = dtProduct($tenant);

    $customer = new Customer(['name' => 'Toggle Customer', 'phone' => '0300-5559999', 'address' => 'Main Bazaar']);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    // Discounted bill while the module is on: 2 × 500, 10% off → 900, paid 400 → baqaya 500.
    $this->actingAs($cashier)->postJson(route('pos.store'), array_merge(
        dtPayload([['id' => $product->id, 'qty' => 2]], 400, ['discount_type' => 'percent', 'discount_value' => 10]),
        ['customer_id' => $customer->id]
    ))->assertOk();

    $order = Order::first();

    // Super Admin switches the module off afterwards.
    $tenant->update(['enabled_modules' => dtModulesWithoutDiscount()]);

    // Returning one item must still credit 500 × 0.9 = 450, not 500.
    $this->actingAs($cashier)->postJson(route('sale-returns.store'), [
        'items'    => json_encode([['id' => $product->id, 'qty' => 1]]),
        'order_id' => $order->id,
        'reason'   => 'Customer return',
    ])->assertOk()->assertJsonPath('total_return', 450);
});

test('backfill migration adds pos_discount to tenants with an explicit module list', function () {
    $explicit = dtTenant('Backfill Explicit Mart', ['pos', 'products', 'customers']);
    $already  = dtTenant('Backfill Already Mart', ['pos', 'pos_discount']);
    $nullList = dtTenant('Backfill Null Mart');

    $migration = require database_path('migrations/2026_12_20_000001_backfill_pos_discount_module.php');
    $migration->up();

    $explicit->refresh();
    expect($explicit->discountEnabled())->toBeTrue()
        ->and($explicit->enabled_modules)->toContain('pos', 'products', 'customers', 'pos_discount');

    $already->refresh();
    expect($already->enabled_modules)->toBe(['pos', 'pos_discount']);

    // Null list = everything on, left untouched.
    $nullList->refresh();
    expect($nullList->enabled_modules)->toBeNull()
        ->and($nullList->discountEnabled())->toBeTrue();
});

test('super admin can switch the discount module off and on for an account', function () {
    $superAdmin = User::create([
        'name'              => 'Super Admin',
        'email'             => 'super-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'super_admin',
        'email_verified_at' => now(),
    ]);

    $tenant = dtTenant('Toggle Admin Mart');
    expect($tenant->discountEnabled())->toBeTrue();

    // Switch OFF: save every module except pos_discount.
    $this->actingAs($superAdmin)
        ->patch(route('admin.tenants.modules', $tenant), ['enabled_modules' => dtModulesWithoutDiscount()])
        ->assertRedirect();

    expect($tenant->fresh()->discountEnabled())->toBeFalse();

    // Switch back ON.
    $this->actingAs($superAdmin)
        ->patch(route('admin.tenants.modules', $tenant), ['enabled_modules' => array_keys(Tenant::AVAILABLE_MODULES)])
        ->assertRedirect();

    expect($tenant->fresh()->discountEnabled())->toBeTrue();

    // Unknown module keys are never stored.
    $this->actingAs($superAdmin)
        ->patch(route('admin.tenants.modules', $tenant), ['enabled_modules' => ['pos', 'pos_discount', 'bogus_module']])
        ->assertRedirect();

    expect($tenant->fresh()->enabled_modules)->toBe(['pos', 'pos_discount']);
});
