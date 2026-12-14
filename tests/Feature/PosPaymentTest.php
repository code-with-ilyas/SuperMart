<?php

use App\Models\Branch;
use App\Models\Customer;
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

function posTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function posCashier(Tenant $tenant): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Main Branch',
        'is_primary' => true,
    ]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'POS Cashier',
        'email'             => 'pos-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function posProduct(Tenant $tenant, float $price = 500, float $stockQty = 50): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => 'Test Milk 1L',
        'sku'           => 'SKU-' . uniqid(),
        'category_id'   => $category->id,
        'unit_id'       => $unit->id,
        'price'         => $price,
        'selling_price' => $price,
        'cost_price'    => 300,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock([
        'product_id'    => $product->id,
        'current_stock' => $stockQty,
        'quantity'      => $stockQty,
        'stock_type'    => 'in',
    ]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    // FEFO batch stock (POS deducts from batches as well as the legacy row)
    $batch = new StockBatch([
        'product_id'         => $product->id,
        'stock_id'           => $stock->id,
        'batch_number'       => 'B-' . uniqid(),
        'expiry_date'        => now()->addYear(),
        'quantity'           => $stockQty,
        'remaining_quantity' => $stockQty,
        'cost_per_unit'      => 300,
        'status'             => 'active',
    ]);
    $batch->tenant_id = $tenant->id;
    $batch->save();

    return $product;
}

function posCustomer(Tenant $tenant): Customer
{
    $customer = new Customer([
        'name'    => 'Baqaya Customer',
        'phone'   => '0300-1112233',
        'address' => 'Main Bazaar',
    ]);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    return $customer;
}

function posPayload(Product $product, float $total, float $paid, ?int $customerId = null, ?float $clientRemaining = null): array
{
    return [
        'total'             => $total,
        'items'             => json_encode([['id' => $product->id, 'qty' => 2, 'price' => $total / 2]]),
        'customer_id'       => $customerId,
        'paid_amount'       => $paid,
        'remaining_balance' => $clientRemaining ?? max($total - $paid, 0),
        'payment_type'      => 'cash',
    ];
}

test('partial payment with a customer saves the correct due (baqaya)', function () {
    $tenant   = posTenant('POS Mart');
    $cashier  = posCashier($tenant);
    $product  = posProduct($tenant);
    $customer = posCustomer($tenant);

    $response = $this->actingAs($cashier)->postJson(route('pos.store'), posPayload($product, 1000, 400, $customer->id));

    $response->assertOk()->assertJson(['success' => true]);

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(1000.0)
        ->and((float) $order->paid_amount)->toBe(400.0)
        ->and((float) $order->remaining_balance)->toBe(600.0)
        ->and($order->customer_id)->toBe($customer->id);
});

test('partial payment without a customer is rejected (walk-in cannot carry due)', function () {
    $tenant  = posTenant('POS Mart');
    $cashier = posCashier($tenant);
    $product = posProduct($tenant);

    $response = $this->actingAs($cashier)->postJson(route('pos.store'), posPayload($product, 1000, 400, null));

    $response->assertStatus(422)->assertJson(['success' => false]);
    expect(Order::count())->toBe(0);
});

test('overpayment stores paid capped at total with zero due', function () {
    $tenant  = posTenant('POS Mart');
    $cashier = posCashier($tenant);
    $product = posProduct($tenant);

    // Customer handed over Rs 1,500 for a Rs 1,000 bill (Rs 500 change).
    $response = $this->actingAs($cashier)->postJson(route('pos.store'), posPayload($product, 1000, 1500, null));

    $response->assertOk()->assertJson(['success' => true]);

    $order = Order::first();
    expect((float) $order->paid_amount)->toBe(1000.0)
        ->and((float) $order->remaining_balance)->toBe(0.0);
    $response->assertJsonPath('change', 500);
});

test('full payment leaves zero due', function () {
    $tenant  = posTenant('POS Mart');
    $cashier = posCashier($tenant);
    $product = posProduct($tenant);

    $response = $this->actingAs($cashier)->postJson(route('pos.store'), posPayload($product, 1000, 1000, null));

    $response->assertOk()->assertJson(['success' => true]);

    $order = Order::first();
    expect((float) $order->paid_amount)->toBe(1000.0)
        ->and((float) $order->remaining_balance)->toBe(0.0);
});

test('server ignores a wrong client-sent remaining_balance', function () {
    $tenant   = posTenant('POS Mart');
    $cashier  = posCashier($tenant);
    $product  = posProduct($tenant);
    $customer = posCustomer($tenant);

    // Client claims nothing is due, but only Rs 250 of Rs 1,000 was paid.
    $response = $this->actingAs($cashier)->postJson(route('pos.store'), posPayload($product, 1000, 250, $customer->id, 0));

    $response->assertOk()->assertJson(['success' => true]);

    $order = Order::first();
    expect((float) $order->paid_amount)->toBe(250.0)
        ->and((float) $order->remaining_balance)->toBe(750.0);
});

test('negative paid amount is rejected', function () {
    $tenant  = posTenant('POS Mart');
    $cashier = posCashier($tenant);
    $product = posProduct($tenant);

    $response = $this->actingAs($cashier)->postJson(route('pos.store'), posPayload($product, 1000, -50, null));

    $response->assertStatus(422);
    expect(Order::count())->toBe(0);
});
