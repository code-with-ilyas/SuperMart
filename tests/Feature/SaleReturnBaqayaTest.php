<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\ExpenseCategory;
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
| Phase 2 — Sale return order/customer linkage + baqaya reduction
|--------------------------------------------------------------------------
*/

function srbTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function srbAdmin(Tenant $tenant): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Main Branch',
        'is_primary' => true,
    ]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Return Admin',
        'email'             => 'srb-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function srbCustomer(Tenant $tenant, string $name = 'Baqaya Customer'): Customer
{
    $customer = new Customer([
        'name'    => $name,
        'phone'   => '0300-7771234',
        'address' => 'Main Bazaar',
    ]);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    return $customer;
}

/**
 * Product price 500, batches: A cost 200 qty 10 (FEFO first),
 * B cost 300 qty 10. Stock 20.
 */
function srbProduct(Tenant $tenant, string $name = 'SRB Milk 1L'): Product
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
        'price'         => 500,
        'selling_price' => 500,
        'cost_price'    => 250,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock([
        'product_id'    => $product->id,
        'current_stock' => 20,
        'quantity'      => 20,
        'stock_type'    => 'in',
    ]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    foreach ([
        ['batch' => 'A-EARLY', 'expiry' => now()->addDays(30), 'cost' => 200, 'qty' => 10],
        ['batch' => 'B-LATE',  'expiry' => now()->addDays(90), 'cost' => 300, 'qty' => 10],
    ] as $b) {
        $batch = new StockBatch([
            'product_id'         => $product->id,
            'stock_id'           => $stock->id,
            'batch_number'       => $b['batch'],
            'expiry_date'        => $b['expiry'],
            'quantity'           => $b['qty'],
            'remaining_quantity' => $b['qty'],
            'cost_per_unit'      => $b['cost'],
            'status'             => 'active',
        ]);
        $batch->tenant_id = $tenant->id;
        $batch->save();
    }

    return $product;
}

function srbSell(User $admin, Product $product, float $qty, ?Customer $customer = null, ?float $paid = null): Order
{
    $total = $qty * 500;
    $paid ??= $total;

    $response = test()->actingAs($admin)->postJson(route('pos.store'), [
        'total'             => $total,
        'items'             => json_encode([['id' => $product->id, 'qty' => $qty]]),
        'customer_id'       => $customer?->id,
        'paid_amount'       => $paid,
        'remaining_balance' => max($total - $paid, 0),
        'payment_type'      => 'cash',
    ])->assertOk()->assertJson(['success' => true]);

    return Order::findOrFail($response->json('order_id'));
}

function srbReturn(User $admin, Product $product, float $qty, ?Order $order = null)
{
    return test()->actingAs($admin)->postJson(route('sale-returns.store'), [
        'items'    => json_encode([['id' => $product->id, 'qty' => $qty]]),
        'order_id' => $order?->id,
        'reason'   => 'Customer return',
    ]);
}

function srbStockQty(Product $product): float
{
    return (float) Stock::where('product_id', $product->id)->value('current_stock');
}

test('order-linked return saves linkage and reduces order baqaya', function () {
    $tenant   = srbTenant('Linked Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 400); // total 1000, due 600
    expect((float) $order->fresh()->remaining_balance)->toBe(600.0);

    $response = srbReturn($admin, $product, 1, $order)->assertOk()->assertJson(['success' => true]);

    $return = SaleReturn::first();
    expect($return->order_id)->toBe($order->id)
        ->and($return->customer_id)->toBe($customer->id)
        ->and((float) $return->price)->toBe(500.0)
        ->and((float) $return->total_amount)->toBe(500.0);

    // Baqaya: 600 − 500 = 100; paid grows by the credit allocation.
    expect((float) $order->fresh()->remaining_balance)->toBe(100.0)
        ->and((float) $order->fresh()->paid_amount)->toBe(900.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(100.0);

    $credit = CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->first();
    expect($credit)->not->toBeNull()
        ->and((float) $credit->amount)->toBe(500.0)
        ->and($credit->sale_return_id)->toBe($return->id)
        ->and($credit->allocatedTotal())->toBe(500.0)
        ->and($credit->unallocatedAmount())->toBe(0.0);

    expect((float) $response->json('baqaya.order_remaining'))->toBe(100.0);
    expect(srbStockQty($product))->toBe(19.0); // 20 − 2 + 1
});

test('return beyond remaining creates advance credit that adjusts the next payment', function () {
    $tenant   = srbTenant('Credit Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $first = srbSell($admin, $product, 1, $customer, 500); // fully paid
    srbReturn($admin, $product, 1, $first)->assertOk();

    // Nothing to allocate against: full 500 becomes advance credit.
    expect($customer->fresh()->baqayaBalance())->toBe(-500.0)
        ->and($customer->fresh()->advanceCredit())->toBe(500.0);

    $second = srbSell($admin, $product, 2, $customer, 200); // total 1000, due 800
    expect((float) $second->fresh()->remaining_balance)->toBe(800.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(300.0); // net of credit

    // Paying the net 300 consumes the 500 credit first, then cash.
    $this->actingAs($admin)->post(route('customers.payments.store', $customer), [
        'amount'         => 300,
        'payment_method' => 'cash',
    ])->assertRedirect(route('customers.ledger', $customer));

    expect((float) $second->fresh()->remaining_balance)->toBe(0.0)
        ->and((float) $second->fresh()->paid_amount)->toBe(1000.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(0.0)
        ->and($customer->fresh()->advanceCredit())->toBe(0.0);

    $credit = CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->first();
    expect($credit->allocatedTotal())->toBe(500.0)
        ->and($credit->unallocatedAmount())->toBe(0.0);
});

test('payment amount is validated against net baqaya after credit', function () {
    $tenant   = srbTenant('Net Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $first = srbSell($admin, $product, 1, $customer, 500);
    srbReturn($admin, $product, 1, $first)->assertOk();

    $second = srbSell($admin, $product, 2, $customer, 200); // due 800, net 300

    // 400 exceeds the net baqaya of 300 — rejected, credit untouched.
    $this->actingAs($admin)->post(route('customers.payments.store', $customer), [
        'amount'         => 400,
        'payment_method' => 'cash',
    ])->assertSessionHasErrors('amount');

    // Transaction rolled back: credit still unallocated, net baqaya 300.
    expect((float) $second->fresh()->remaining_balance)->toBe(800.0)
        ->and($customer->fresh()->returnCreditBalance())->toBe(500.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(300.0);
});

test('returnable cap is enforced per order and cumulatively', function () {
    $tenant   = srbTenant('Cap Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 1000);

    srbReturn($admin, $product, 3, $order)->assertStatus(422);
    srbReturn($admin, $product, 1, $order)->assertOk();
    srbReturn($admin, $product, 2, $order)->assertStatus(422); // only 1 left
    srbReturn($admin, $product, 1, $order)->assertOk();
    srbReturn($admin, $product, 1, $order)->assertStatus(422); // nothing left

    expect(SaleReturn::where('status', 'completed')->count())->toBe(2);
});

test('return rejects products not on the order and other tenants orders', function () {
    $tenant   = srbTenant('Guard Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);
    $other    = srbProduct($tenant, 'SRB Oil 1L');

    $order = srbSell($admin, $product, 1, $customer, 500);

    // Product not on the order
    srbReturn($admin, $other, 1, $order)->assertStatus(422);

    // Other tenant's admin cannot return against this order
    $tenantB = srbTenant('Other Mart');
    $adminB  = srbAdmin($tenantB);

    srbReturn($adminB, $product, 1, $order)->assertStatus(422);

    expect(SaleReturn::count())->toBe(0);
});

test('walk-in return without order still works and does not touch baqaya', function () {
    $tenant   = srbTenant('Walkin Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $dueOrder = srbSell($admin, $product, 2, $customer, 400); // due 600
    srbSell($admin, $product, 1); // walk-in sale

    srbReturn($admin, $product, 1)->assertOk(); // manual, no order

    $return = SaleReturn::first();
    expect($return->order_id)->toBeNull()
        ->and($return->customer_id)->toBeNull()
        ->and(CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->exists())->toBeFalse()
        ->and((float) $dueOrder->fresh()->remaining_balance)->toBe(600.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(600.0);
});

test('rejecting a return restores baqaya and stock; completing again reapplies', function () {
    $tenant   = srbTenant('Reject Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 400); // due 600, stock 18
    srbReturn($admin, $product, 1, $order)->assertOk();    // due 100, stock 19

    $return = SaleReturn::first();

    $this->actingAs($admin)->put(route('sale-returns.update-status', $return->id), [
        'status' => 'rejected',
    ])->assertRedirect();

    expect((float) $order->fresh()->remaining_balance)->toBe(600.0)
        ->and((float) $order->fresh()->paid_amount)->toBe(400.0)
        ->and($customer->fresh()->baqayaBalance())->toBe(600.0)
        ->and(srbStockQty($product))->toBe(18.0)
        ->and(CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->exists())->toBeFalse();

    $this->actingAs($admin)->put(route('sale-returns.update-status', $return->id), [
        'status' => 'completed',
    ])->assertRedirect();

    expect((float) $order->fresh()->remaining_balance)->toBe(100.0)
        ->and(srbStockQty($product))->toBe(19.0)
        ->and(CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->exists())->toBeTrue();
});

test('deleting a return reverses baqaya and stock', function () {
    $tenant   = srbTenant('Delete Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 400);
    srbReturn($admin, $product, 1, $order)->assertOk();

    $return = SaleReturn::first();

    $this->actingAs($admin)->delete(route('sale-returns.destroy', $return->id))
        ->assertRedirect(route('sale-returns.index'));

    expect(SaleReturn::count())->toBe(0)
        ->and((float) $order->fresh()->remaining_balance)->toBe(600.0)
        ->and(srbStockQty($product))->toBe(18.0)
        ->and(CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->exists())->toBeFalse();
});

test('ledger shows return entry, running balance and net summary', function () {
    $tenant   = srbTenant('Ledger Return Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 400); // due 600
    srbReturn($admin, $product, 1, $order)->assertOk();    // net due 100

    $response = $this->actingAs($admin)->get(route('customers.ledger', $customer));

    $response->assertOk();
    $response->assertSee('RETURN');
    $response->assertSee('Sale Return #');
    $response->assertSee('Order #' . $order->id);
    $response->assertSee('Sale Returns');
    $response->assertSee('Rs 100.00');   // closing baqaya
    $response->assertSee('Rs 500.00');   // returns total

    // Print view carries the same return entry
    $print = $this->actingAs($admin)->get(route('customers.ledger.print', $customer));
    $print->assertOk();
    $print->assertSee('Sale Return #');
    $print->assertSee('Sale Returns');

    // Ledger index: returns column + net baqaya
    $index = $this->actingAs($admin)->get(route('customer-ledger.index'));
    $index->assertOk();
    $index->assertSee('Returns');
    $index->assertSee('Rs 100.00');
});

test('ledger shows advance credit when returns exceed dues', function () {
    $tenant   = srbTenant('Advance Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 1, $customer, 500);
    srbReturn($admin, $product, 1, $order)->assertOk();

    $response = $this->actingAs($admin)->get(route('customers.ledger', $customer));

    $response->assertOk();
    $response->assertSee('Advance Credit');
    $response->assertSee('Rs 500.00');
});

test('linked return keeps profit correct (Phase 1 consistency)', function () {
    $tenant   = srbTenant('Profit Return Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 4, $customer, 2000); // revenue 2000, COGS 4×200=800
    srbReturn($admin, $product, 1, $order)->assertOk();     // restored cost 200

    $category = new ExpenseCategory(['name' => 'Rent', 'code' => 'RENT-' . uniqid(), 'status' => true]);
    $category->tenant_id = $tenant->id;
    $category->save();

    $expense = new Expense([
        'expense_category_id' => $category->id,
        'amount'              => 100,
        'expense_date'        => now()->toDateString(),
        'description'         => 'Shop rent',
        'user_id'             => $admin->id,
        'payment_method'      => 'cash',
        'status'              => true,
    ]);
    $expense->tenant_id = $tenant->id;
    $expense->branch_id = $admin->branch_id;
    $expense->save();

    $p = app(ProfitCalculator::class)->forPeriod($tenant->id);

    expect($p['gross_sales'])->toBe(2000.0)
        ->and($p['sale_returns'])->toBe(500.0)
        ->and($p['net_sales'])->toBe(1500.0)
        ->and($p['cogs'])->toBe(600.0)        // 800 − 200 restored, no double count
        ->and($p['gross_profit'])->toBe(900.0)
        ->and($p['net_profit'])->toBe(800.0); // 900 − 100 expense
});

test('return credit cannot be reversed through payment reversal', function () {
    $tenant   = srbTenant('No Reverse Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 400);
    srbReturn($admin, $product, 1, $order)->assertOk();

    $credit = CustomerPayment::where('type', CustomerPayment::TYPE_RETURN_CREDIT)->first();

    $this->actingAs($admin)->delete(route('customers.payments.destroy', [$customer, $credit]))
        ->assertSessionHasErrors('amount');

    expect(CustomerPayment::whereKey($credit->id)->exists())->toBeTrue()
        ->and((float) $order->fresh()->remaining_balance)->toBe(100.0);
});

test('order search and items endpoints return returnable quantities', function () {
    $tenant   = srbTenant('Search Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant, 'Searchable Customer');
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 3, $customer, 500); // due 1000
    srbReturn($admin, $product, 1, $order)->assertOk();

    $search = $this->actingAs($admin)->getJson(route('sale-returns.search-orders', ['query' => 'Searchable']));
    $search->assertOk();
    expect($search->json())->toHaveCount(1)
        ->and($search->json('0.id'))->toBe($order->id);

    $items = $this->actingAs($admin)->getJson(route('sale-returns.order-items', $order->id));
    $items->assertOk()->assertJson(['success' => true]);
    expect((float) $items->json('items.0.sold_qty'))->toBe(3.0)
        ->and((float) $items->json('items.0.returned_qty'))->toBe(1.0)
        ->and((float) $items->json('items.0.returnable_qty'))->toBe(2.0)
        ->and((float) $items->json('order.remaining'))->toBe(500.0); // 1000 − 500 credit

    // Cross-tenant order items are not visible
    $tenantB = srbTenant('Search Other Mart');
    $adminB  = srbAdmin($tenantB);
    $this->actingAs($adminB)->getJson(route('sale-returns.order-items', $order->id))->assertNotFound();
});

test('POS history shows returned amount on the order', function () {
    $tenant   = srbTenant('History Mart');
    $admin    = srbAdmin($tenant);
    $customer = srbCustomer($tenant);
    $product  = srbProduct($tenant);

    $order = srbSell($admin, $product, 2, $customer, 1000);
    srbReturn($admin, $product, 1, $order)->assertOk();

    $response = $this->actingAs($admin)->get(route('pos.history'));

    $response->assertOk();
    $response->assertSee('Returned RS 500.00');
});
