<?php

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Models\Tenant;
use App\Models\User;
use App\Services\ProfitCalculator;
use App\Services\StockBatchService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Phase 1 — Asal Profit (FEFO cost snapshot + COGS profit reports)
|--------------------------------------------------------------------------
*/

function cogsTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function cogsAdmin(Tenant $tenant): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Main Branch',
        'is_primary' => true,
    ]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Profit Admin',
        'email'             => 'profit-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

/**
 * Product (price 500, cost_price 250) with two FEFO batches:
 *  - Batch A: expires sooner, cost 200, qty 10  (sells first)
 *  - Batch B: expires later,  cost 300, qty 10
 * Stock row = 20. cost_price (250) deliberately differs from both batch
 * costs so tests prove the batch cost — not cost_price — is snapshotted.
 */
function cogsProduct(Tenant $tenant): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => 'COGS Milk 1L',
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

function cogsSell(User $admin, Product $product, float $qty): void
{
    test()->actingAs($admin)->postJson(route('pos.store'), [
        'total'             => $qty * 500,
        'items'             => json_encode([['id' => $product->id, 'qty' => $qty]]),
        'customer_id'       => null,
        'paid_amount'       => $qty * 500,
        'remaining_balance' => 0,
        'payment_type'      => 'cash',
    ])->assertOk()->assertJson(['success' => true]);
}

function cogsExpense(Tenant $tenant, User $admin, float $amount): void
{
    $category = new ExpenseCategory(['name' => 'Rent', 'code' => 'RENT-' . uniqid(), 'status' => true]);
    $category->tenant_id = $tenant->id;
    $category->save();

    $expense = new Expense([
        'expense_category_id' => $category->id,
        'amount'              => $amount,
        'expense_date'        => now()->toDateString(),
        'description'         => 'Shop rent',
        'user_id'             => $admin->id,
        'payment_method'      => 'cash',
        'status'              => true,
    ]);
    $expense->tenant_id = $tenant->id;
    $expense->branch_id = $admin->branch_id;
    $expense->save();
}

test('POS sale stores the FEFO batch cost snapshot on the order item', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);

    cogsSell($admin, $product, 4);

    $item = OrderItem::first();
    expect((float) $item->unit_cost)->toBe(200.0)          // Batch A cost, not cost_price 250
        ->and((float) $item->cost_total)->toBe(800.0)      // 4 × 200
        ->and((float) StockBatch::where('batch_number', 'A-EARLY')->value('remaining_quantity'))->toBe(6.0)
        ->and((float) StockBatch::where('batch_number', 'B-LATE')->value('remaining_quantity'))->toBe(10.0);
});

test('a sale spanning two batches stores the blended FEFO cost', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);

    cogsSell($admin, $product, 12); // 10 from A @200 + 2 from B @300

    $item = OrderItem::first();
    expect((float) $item->cost_total)->toBe(2600.0)
        ->and((float) $item->unit_cost)->toBe(216.67);
});

test('zero-cost batches fall back to the product cost_price for the snapshot', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);

    StockBatch::where('product_id', $product->id)->update(['cost_per_unit' => 0]);

    cogsSell($admin, $product, 2);

    $item = OrderItem::first();
    expect((float) $item->unit_cost)->toBe(250.0)
        ->and((float) $item->cost_total)->toBe(500.0);
});

test('profit calculator: sales − COGS − expenses − disposal = net profit', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);

    cogsSell($admin, $product, 10);          // revenue 5000, COGS 2000 (Batch A)
    cogsExpense($tenant, $admin, 500);       // expenses 500

    // Dispose 1 unit of Batch B (cost 300) → disposal loss 300
    $batchB = StockBatch::where('batch_number', 'B-LATE')->first();
    $this->actingAs($admin);
    app(StockBatchService::class)->dispose($batchB, 1, 'expired');

    $p = app(ProfitCalculator::class)->forPeriod($tenant->id);

    expect($p['gross_sales'])->toBe(5000.0)
        ->and($p['net_sales'])->toBe(5000.0)
        ->and($p['cogs'])->toBe(2000.0)
        ->and($p['gross_profit'])->toBe(3000.0)
        ->and($p['expenses'])->toBe(500.0)
        ->and($p['disposal_losses'])->toBe(300.0)
        ->and($p['net_profit'])->toBe(2200.0)
        ->and($p['orders_count'])->toBe(1);

    // The Profit Report screen shows the same breakdown.
    $this->actingAs($admin)
        ->get(route('reports.profit', ['range' => 'lifetime']))
        ->assertOk()
        ->assertSee('Cost of Goods Sold')
        ->assertSee('2,200')
        ->assertSee('Disposal Loss');
});

test('trading report profit is COGS-based, not sale minus purchase', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);

    cogsSell($admin, $product, 10);          // revenue 5000, COGS 2000
    cogsExpense($tenant, $admin, 500);

    // A big purchase in the same period must NOT crush the profit:
    // old formula gave 5000 − 10000 = −5000; asal profit is 2500.
    $supplier = new Supplier(['name' => 'COGS Supplier']);
    $supplier->tenant_id = $tenant->id;
    $supplier->save();

    $purchase = new SupplierPurchase([
        'supplier_id'   => $supplier->id,
        'invoice_no'    => 'INV-COGS-1',
        'purchase_date' => now()->toDateString(),
        'subtotal'      => 10000,
        'total_amount'  => 10000,
        'grand_total'   => 10000,
        'status'        => 'completed',
    ]);
    $purchase->tenant_id = $tenant->id;
    $purchase->branch_id = $admin->branch_id;
    $purchase->save();

    $this->actingAs($admin)
        ->get(route('trading-report'))
        ->assertOk()
        ->assertSee('2,500.00')        // net profit: 5000 − 2000 − 500
        ->assertSee('COGS (FEFO cost)')
        ->assertDontSee('-5,000.00');  // old sale − purchase figure
});

test('a completed sale return reduces both revenue and COGS in profit', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);

    cogsSell($admin, $product, 10);          // revenue 5000, COGS 2000

    $this->actingAs($admin)->postJson(route('sale-returns.store'), [
        'items' => json_encode([['id' => $product->id, 'qty' => 2]]),
    ])->assertOk()->assertJson(['success' => true]);

    // Return restores into Batch A (cost 200): restored cost 2 × 200 = 400
    $return = SaleReturn::first();
    expect((float) $return->unit_cost)->toBe(200.0)
        ->and((float) $return->cost_total)->toBe(400.0);

    $p = app(ProfitCalculator::class)->forPeriod($tenant->id);

    expect($p['gross_sales'])->toBe(5000.0)
        ->and($p['sale_returns'])->toBe(1000.0)
        ->and($p['net_sales'])->toBe(4000.0)
        ->and($p['cogs'])->toBe(1600.0)      // 2000 − 400 restored
        ->and($p['gross_profit'])->toBe(2400.0)
        ->and($p['net_profit'])->toBe(2400.0);
});

test('backfill command fills null cost snapshots once and is idempotent', function () {
    $tenant  = cogsTenant('COGS Mart');
    $admin   = cogsAdmin($tenant);
    $product = cogsProduct($tenant);
    $product->update(['cost_price' => 180]);

    // Simulate a pre-Phase-1 sale line with no cost snapshot.
    $order = new Order([
        'user_id'           => $admin->id,
        'total_amount'      => 1000,
        'paid_amount'       => 1000,
        'remaining_balance' => 0,
        'payment_type'      => 'cash',
        'status'            => 'completed',
    ]);
    $order->tenant_id = $tenant->id;
    $order->branch_id = $admin->branch_id;
    $order->save();

    $item = new OrderItem([
        'order_id'   => $order->id,
        'product_id' => $product->id,
        'quantity'   => 4,
        'price'      => 250,
        'total'      => 1000,
    ]);
    $item->tenant_id = $tenant->id;
    $item->save();

    // Dry run writes nothing.
    $this->artisan('orders:backfill-costs', ['--dry-run' => true])->assertExitCode(0);
    expect(OrderItem::find($item->id)->cost_total)->toBeNull();

    $this->artisan('orders:backfill-costs')->assertExitCode(0);
    $filled = OrderItem::find($item->id);
    expect((float) $filled->unit_cost)->toBe(180.0)
        ->and((float) $filled->cost_total)->toBe(720.0);

    // Second run changes nothing (idempotent), even if cost_price moved.
    $product->update(['cost_price' => 999]);
    $this->artisan('orders:backfill-costs')->assertExitCode(0);
    $again = OrderItem::find($item->id);
    expect((float) $again->unit_cost)->toBe(180.0)
        ->and((float) $again->cost_total)->toBe(720.0);
});

test('profit ignores other tenants and non-completed orders', function () {
    $tenantA  = cogsTenant('COGS Mart A');
    $adminA   = cogsAdmin($tenantA);
    $productA = cogsProduct($tenantA);
    cogsSell($adminA, $productA, 10);        // A: revenue 5000, COGS 2000

    $tenantB  = cogsTenant('COGS Mart B');
    $adminB   = cogsAdmin($tenantB);
    $productB = cogsProduct($tenantB);
    cogsSell($adminB, $productB, 10);        // B: revenue 5000 — must not leak into A

    // A non-completed order for A must not count either.
    $pending = new Order([
        'user_id'           => $adminA->id,
        'total_amount'      => 7777,
        'paid_amount'       => 0,
        'remaining_balance' => 7777,
        'payment_type'      => 'cash',
        'status'            => 'pending',
    ]);
    $pending->tenant_id = $tenantA->id;
    $pending->branch_id = $adminA->branch_id;
    $pending->save();

    $pendingItem = new OrderItem([
        'order_id'   => $pending->id,
        'product_id' => $productA->id,
        'quantity'   => 1,
        'price'      => 7777,
        'total'      => 7777,
        'unit_cost'  => 1111,
        'cost_total' => 1111,
    ]);
    $pendingItem->tenant_id = $tenantA->id;
    $pendingItem->save();

    $p = app(ProfitCalculator::class)->forPeriod($tenantA->id);

    expect($p['gross_sales'])->toBe(5000.0)
        ->and($p['cogs'])->toBe(2000.0)
        ->and($p['net_profit'])->toBe(3000.0)
        ->and($p['orders_count'])->toBe(1);
});
