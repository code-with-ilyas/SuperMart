<?php

use App\Models\Branch;
use App\Models\DraftOrder;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\StockDisposal;
use App\Models\StockReport;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPurchase;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StockReportGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Phase 5 — coverage for modules without dedicated tests + B7 snapshot
|--------------------------------------------------------------------------
*/

function p5Tenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function p5Admin(Tenant $tenant): User
{
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'P5 Admin',
        'email'             => 'p5-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function p5Product(Tenant $tenant, float $price = 500, float $cost = 300, float $qty = 50): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name' => 'P5 Item', 'sku' => 'SKU-' . uniqid(),
        'category_id' => $category->id, 'unit_id' => $unit->id,
        'price' => $price, 'selling_price' => $price, 'cost_price' => $cost, 'status' => 1,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => $qty, 'quantity' => $qty, 'stock_type' => 'in', 'cost_per_unit' => $cost]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    $batch = new StockBatch([
        'product_id' => $product->id, 'stock_id' => $stock->id,
        'batch_number' => 'B-' . uniqid(), 'expiry_date' => now()->addDays(5),
        'quantity' => $qty, 'remaining_quantity' => $qty,
        'cost_per_unit' => $cost, 'status' => 'active',
    ]);
    $batch->tenant_id = $tenant->id;
    $batch->save();

    return $product;
}

// ---------------------------------------------------------------- Expenses

test('expense can be created and is tenant isolated', function () {
    $tenantA = p5Tenant('Exp A');
    $tenantB = p5Tenant('Exp B');
    $adminA  = p5Admin($tenantA);
    $adminB  = p5Admin($tenantB);

    $category = new ExpenseCategory(['name' => 'Bijli', 'status' => true]);
    $category->tenant_id = $tenantA->id;
    $category->save();

    $this->actingAs($adminA)
        ->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'amount' => 2500,
            'expense_date' => now()->toDateString(),
            'description' => 'Bijli ka bill',
        ])
        ->assertRedirect(route('expenses.index'));

    expect(Expense::where('tenant_id', $tenantA->id)->count())->toBe(1);

    // Tenant B cannot use tenant A's category.
    $this->actingAs($adminB)
        ->post(route('expenses.store'), [
            'expense_category_id' => $category->id,
            'amount' => 100,
            'expense_date' => now()->toDateString(),
        ])
        ->assertSessionHasErrors('expense_category_id');

    expect(Expense::where('tenant_id', $tenantB->id)->count())->toBe(0);
});

// ---------------------------------------------------------- Stock adjustment

test('stock adjustment store changes stock and batch', function () {
    $tenant  = p5Tenant('Adj Store');
    $admin   = p5Admin($tenant);
    $product = p5Product($tenant, qty: 50);

    $this->actingAs($admin)
        ->post(route('stock_adjustments.store'), [
            'product_id' => $product->id,
            'actual_quantity' => 42,
            'reason' => 'Damaged',
            'date' => now()->toDateString(),
        ])
        ->assertRedirect(route('stock_adjustments.index'));

    $stock = Stock::where('product_id', $product->id)->first();
    $batch = StockBatch::where('product_id', $product->id)->first();

    expect((float) $stock->current_stock)->toBe(42.0)
        ->and((float) $batch->remaining_quantity)->toBe(42.0);

    $this->assertDatabaseHas('stock_adjustments', [
        'product_id' => $product->id,
        'adjusted_quantity' => -8,
    ]);
});

// ------------------------------------------------------------------ Disposal

test('disposing expired stock reduces stock and records the loss', function () {
    $tenant  = p5Tenant('Disposal');
    $admin   = p5Admin($tenant);
    $product = p5Product($tenant, cost: 300, qty: 50);
    $batch   = StockBatch::where('product_id', $product->id)->first();

    $this->actingAs($admin)
        ->post(route('short-expiry.dispose', $batch), [
            'quantity' => 5,
            'reason' => 'expired',
        ])
        ->assertRedirect();

    expect((float) $batch->fresh()->remaining_quantity)->toBe(45.0)
        ->and((float) Stock::where('product_id', $product->id)->first()->current_stock)->toBe(45.0);

    $disposal = StockDisposal::where('product_id', $product->id)->first();
    expect($disposal)->not->toBeNull()
        ->and((float) $disposal->loss_value)->toBe(1500.0); // 5 × 300
});

// ----------------------------------------------------------- Supplier payment

test('supplier payment reduces the supplier due', function () {
    $tenant = p5Tenant('SupPay');
    $admin  = p5Admin($tenant);

    $supplier = new Supplier(['name' => 'Metro Wholesale']);
    $supplier->tenant_id = $tenant->id;
    $supplier->save();

    $purchase = new SupplierPurchase([
        'supplier_id' => $supplier->id,
        'invoice_no' => 'INV-' . uniqid(),
        'purchase_date' => now()->toDateString(),
        'subtotal' => 5000, 'grand_total' => 5000, 'total_amount' => 5000,
        'status' => 'received', 'received_date' => now()->toDateString(),
    ]);
    $purchase->tenant_id = $tenant->id;
    $purchase->save();

    $due = fn () => (float) SupplierPurchase::where('supplier_id', $supplier->id)
            ->where('status', '!=', 'cancelled')->sum('grand_total')
        - (float) SupplierPayment::where('supplier_id', $supplier->id)->sum('amount');

    expect($due())->toBe(5000.0);

    $this->actingAs($admin)
        ->post(route('supplier-payments.store'), [
            'supplier_id' => $supplier->id,
            'amount' => 2000,
            'payment_date' => now()->toDateString(),
        ])
        ->assertRedirect();

    expect($due())->toBe(3000.0);
});

// ---------------------------------------------------------------- POS drafts

test('pos draft save list and delete flow works', function () {
    $tenant  = p5Tenant('Drafts');
    $admin   = p5Admin($tenant);
    $product = p5Product($tenant);

    $items = [['product_id' => $product->id, 'quantity' => 2, 'price' => 500]];

    $this->actingAs($admin)
        ->postJson(route('pos.draft.store'), [
            'items' => json_encode($items),
            'total' => 1000,
        ])
        ->assertOk();

    $draft = DraftOrder::where('user_id', $admin->id)->first();
    expect($draft)->not->toBeNull();

    $this->actingAs($admin)->get(route('pos.drafts'))->assertOk();

    // Another user of the same tenant cannot delete someone else's draft.
    $other = p5Admin($tenant);
    $this->actingAs($other)
        ->deleteJson(route('pos.draft.delete', $draft->id))
        ->assertNotFound();

    $this->actingAs($admin)
        ->deleteJson(route('pos.draft.delete', $draft->id))
        ->assertOk();

    expect(DraftOrder::find($draft->id))->toBeNull();
});

// ------------------------------------------------------ Super admin suspend

test('super admin suspend blocks tenant user and activate restores access', function () {
    config([
        'saas.super_admin.email' => 'superadmin@example.com',
        'saas.super_admin.password' => 'test-super-admin-password',
    ]);
    $this->seed(DatabaseSeeder::class);
    $superAdmin = User::where('email', 'superadmin@example.com')->first();

    $tenant = p5Tenant('Toggle Mart');
    $admin  = p5Admin($tenant);

    $this->actingAs($admin)->get('/dashboard')->assertOk();

    $this->actingAs($superAdmin)
        ->patch(route('admin.tenants.toggle', $tenant))
        ->assertRedirect();

    expect($tenant->fresh()->is_active)->toBeFalse();

    // Fresh user instance so the tenant relation is re-read after toggle.
    $this->actingAs($admin->fresh())
        ->get('/dashboard')
        ->assertForbidden()
        ->assertSee('Workspace Access Paused');

    $this->actingAs($superAdmin)
        ->patch(route('admin.tenants.toggle', $tenant))
        ->assertRedirect();

    expect($tenant->fresh()->is_active)->toBeTrue();

    $this->actingAs($admin)->get('/dashboard')->assertOk();
});

// ------------------------------------------------------------- B7 snapshot

test('stock report keeps frozen snapshot prices after product price change (B7)', function () {
    $tenant  = p5Tenant('Snapshot');
    $admin   = p5Admin($tenant);
    $product = p5Product($tenant, price: 500, cost: 300);

    $lastMonth = now()->subMonthNoOverflow();

    // A sale last month gives the month stock movement data.
    $soldAt = $lastMonth->copy()->startOfMonth()->addDays(4);
    $order = new \App\Models\Order([
        'user_id' => $admin->id, 'total_amount' => 1500, 'paid_amount' => 1500,
        'remaining_balance' => 0, 'payment_type' => 'cash', 'status' => 'completed',
    ]);
    $order->tenant_id = $tenant->id;
    $order->created_at = $soldAt;
    $order->updated_at = $soldAt;
    $order->save();

    $item = new \App\Models\OrderItem([
        'order_id' => $order->id, 'product_id' => $product->id,
        'quantity' => 3, 'price' => 500, 'total' => 1500,
    ]);
    $item->tenant_id = $tenant->id;
    $item->created_at = $soldAt;
    $item->updated_at = $soldAt;
    $item->save();

    $result = app(StockReportGenerator::class)->generate(
        $tenant->id, (int) $lastMonth->year, (int) $lastMonth->month
    );

    $report = StockReport::where('tenant_id', $tenant->id)->first();
    expect($report)->not->toBeNull();

    $item = $report->items()->where('product_id', $product->id)->first();
    expect($item)->not->toBeNull()
        ->and((float) $item->sale_price)->toBe(500.0)
        ->and((float) $item->cost_price)->toBe(300.0);

    $frozenSaleValue = (float) $item->sale_value;

    // Prices change after the report was generated...
    $product->update(['price' => 999, 'selling_price' => 999, 'cost_price' => 888]);

    // ...but the stored report must not move.
    $item->refresh();
    expect((float) $item->sale_price)->toBe(500.0)
        ->and((float) $item->cost_price)->toBe(300.0)
        ->and((float) $item->sale_value)->toBe($frozenSaleValue);
});
