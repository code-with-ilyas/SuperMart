<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ProfitCalculator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Phase 4 — POS bill discount (Rs / %)
|--------------------------------------------------------------------------
*/

function p4Tenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function p4Cashier(Tenant $tenant): User
{
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Discount Cashier',
        'email'             => 'p4-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function p4Product(Tenant $tenant, float $price = 500, float $cost = 300, string $name = 'P4 Milk 1L'): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => $name,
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

function p4Customer(Tenant $tenant): Customer
{
    $customer = new Customer(['name' => 'Discount Customer', 'phone' => '0300-5551234', 'address' => 'Main Bazaar']);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    return $customer;
}

function p4Payload(array $items, float $paid, ?int $customerId = null, array $discount = []): array
{
    return array_merge([
        'total'             => 0, // server recomputes; client total is never trusted
        'items'             => json_encode($items),
        'customer_id'       => $customerId,
        'paid_amount'       => $paid,
        'remaining_balance' => 0,
        'payment_type'      => 'cash',
    ], $discount);
}

test('fixed Rs discount reduces the bill total and due is computed after discount', function () {
    $tenant   = p4Tenant('Discount Mart');
    $cashier  = p4Cashier($tenant);
    $product  = p4Product($tenant);
    $customer = p4Customer($tenant);

    // 2 × 500 = 1000 subtotal, Rs 100 discount → bill 900, paid 400 → due 500.
    $response = $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        400,
        $customer->id,
        ['discount_type' => 'amount', 'discount_value' => 100]
    ));

    $response->assertOk()
        ->assertJsonPath('subtotal', 1000)
        ->assertJsonPath('discount_amount', 100)
        ->assertJsonPath('remaining_balance', '500.00');

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(900.0)
        ->and((float) $order->discount)->toBe(100.0)
        ->and($order->discount_type)->toBe('amount')
        ->and((float) $order->discount_value)->toBe(100.0)
        ->and((float) $order->paid_amount)->toBe(400.0)
        ->and((float) $order->remaining_balance)->toBe(500.0)
        // Item prices stay at list price — discount is bill-level.
        ->and((float) $order->items->sum('total'))->toBe(1000.0);
});

test('percent discount is computed from the server subtotal', function () {
    $tenant  = p4Tenant('Percent Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant);

    $response = $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        900,
        null,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ));

    $response->assertOk()->assertJsonPath('discount_amount', 100);

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(900.0)
        ->and((float) $order->discount)->toBe(100.0)
        ->and($order->discount_type)->toBe('percent')
        ->and((float) $order->remaining_balance)->toBe(0.0);
});

test('percent above 100 is rejected and a fixed discount is capped at the subtotal', function () {
    $tenant  = p4Tenant('Cap Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant);

    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        0,
        null,
        ['discount_type' => 'percent', 'discount_value' => 150]
    ))->assertStatus(422);

    expect(Order::count())->toBe(0);

    // Rs 5,000 discount on a Rs 1,000 bill caps at the subtotal → bill 0.
    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        0,
        null,
        ['discount_type' => 'amount', 'discount_value' => 5000]
    ))->assertOk()->assertJsonPath('discount_amount', 1000);

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(0.0)
        ->and((float) $order->discount)->toBe(1000.0)
        ->and((float) $order->remaining_balance)->toBe(0.0);
});

test('server computes the discount itself and ignores client-sent totals and discount amounts', function () {
    $tenant  = p4Tenant('Trust Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant);

    // Client lies: total 1, discount 999 — server must use items + type/value only.
    $payload = p4Payload(
        [['id' => $product->id, 'qty' => 2, 'price' => 1]],
        900,
        null,
        ['discount_type' => 'amount', 'discount_value' => 100, 'discount' => 999]
    );
    $payload['total'] = 1;

    $this->actingAs($cashier)->postJson(route('pos.store'), $payload)
        ->assertOk()
        ->assertJsonPath('subtotal', 1000)
        ->assertJsonPath('discount_amount', 100);

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(900.0)
        ->and((float) $order->discount)->toBe(100.0);
});

test('discounted sale profit uses revenue net of discount with unchanged COGS', function () {
    $tenant  = p4Tenant('Profit Discount Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant); // price 500, cost 300

    // 2 × 500 = 1000, 10% discount → revenue 900, COGS 600 → gross 300.
    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        900,
        null,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ))->assertOk();

    $profit = app(ProfitCalculator::class)->forPeriod($tenant->id);

    expect($profit['gross_sales'])->toBe(900.0)
        ->and($profit['cogs'])->toBe(600.0)
        ->and($profit['gross_profit'])->toBe(300.0)
        ->and($profit['net_profit'])->toBe(300.0);
});

test('sale return on a discounted bill credits the discount-adjusted price', function () {
    $tenant   = p4Tenant('Return Discount Mart');
    $cashier  = p4Cashier($tenant);
    $milk     = p4Product($tenant, 500, 300, 'P4 Milk 1L');
    $oil      = p4Product($tenant, 500, 300, 'P4 Oil 1L');
    $customer = p4Customer($tenant);

    // Milk 500 + Oil 500 = 1000, 10% discount → bill 900, paid 400 → baqaya 500.
    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $milk->id, 'qty' => 1], ['id' => $oil->id, 'qty' => 1]],
        400,
        $customer->id,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ))->assertOk();

    $order = Order::first();
    expect((float) $order->remaining_balance)->toBe(500.0);

    // Return the milk: credit must be 500 × 0.9 = 450, not 500.
    $this->actingAs($cashier)->postJson(route('sale-returns.store'), [
        'items'    => json_encode([['id' => $milk->id, 'qty' => 1]]),
        'order_id' => $order->id,
        'reason'   => 'Customer return',
    ])->assertOk()->assertJsonPath('total_return', 450);

    $return = SaleReturn::first();
    expect((float) $return->price)->toBe(450.0)
        ->and((float) $return->total_amount)->toBe(450.0)
        ->and((float) $order->fresh()->remaining_balance)->toBe(50.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(50.0);

    // Profit stays consistent: revenue 900 − 450, COGS 600 − 300 → gross 150.
    $profit = app(ProfitCalculator::class)->forPeriod($tenant->id);
    expect($profit['net_sales'])->toBe(450.0)
        ->and($profit['cogs'])->toBe(300.0)
        ->and($profit['gross_profit'])->toBe(150.0);
});

test('order items endpoint exposes the discount and effective return prices', function () {
    $tenant   = p4Tenant('Items Discount Mart');
    $cashier  = p4Cashier($tenant);
    $product  = p4Product($tenant);
    $customer = p4Customer($tenant);

    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        400,
        $customer->id,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ))->assertOk();

    $order = Order::first();

    $this->actingAs($cashier)->getJson(route('sale-returns.order-items', $order->id))
        ->assertOk()
        ->assertJsonPath('order.subtotal', 1000)
        ->assertJsonPath('order.discount', 100)
        ->assertJsonPath('order.discount_percent', 10)
        ->assertJsonPath('items.0.price', 450)
        ->assertJsonPath('items.0.list_price', 500);
});

test('invoice shows subtotal, discount line with percent, and discounted total', function () {
    $tenant  = p4Tenant('Invoice Discount Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant);

    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        900,
        null,
        ['discount_type' => 'percent', 'discount_value' => 10]
    ))->assertOk();

    $order = Order::first();

    $this->actingAs($cashier)->get(route('pos.invoice', $order->id))
        ->assertOk()
        ->assertSee('Subtotal')
        ->assertSee('Discount (10%)')
        ->assertSee('Rs 900.00');
});

test('draft saves and restores the bill discount', function () {
    $tenant  = p4Tenant('Draft Discount Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant);

    $this->actingAs($cashier)->postJson(route('pos.draft.store'), [
        'items'          => [['id' => $product->id, 'qty' => 2, 'price' => 500]],
        'customer_id'    => null,
        'total'          => 900,
        'discount_type'  => 'percent',
        'discount_value' => 10,
    ])->assertOk()->assertJson(['success' => true]);

    $draft = DraftOrder::first();
    expect($draft->discount_type)->toBe('percent')
        ->and((float) $draft->discount_value)->toBe(10.0);

    // Loading the draft puts the discount back into the POS page data.
    $this->actingAs($cashier)->get(route('pos.index', ['load_draft' => $draft->id]))
        ->assertOk()
        ->assertSee('discount_value')
        ->assertSee('percent');
});

test('sale without discount keeps the old behaviour', function () {
    $tenant  = p4Tenant('Plain Mart');
    $cashier = p4Cashier($tenant);
    $product = p4Product($tenant);

    $this->actingAs($cashier)->postJson(route('pos.store'), p4Payload(
        [['id' => $product->id, 'qty' => 2]],
        1000
    ))->assertOk()->assertJsonPath('discount_amount', 0);

    $order = Order::first();
    expect((float) $order->total_amount)->toBe(1000.0)
        ->and((float) $order->discount)->toBe(0.0)
        ->and($order->discountFactor())->toBe(1.0);
});
