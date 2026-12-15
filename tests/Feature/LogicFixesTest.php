<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\PurchaseReturn;
use App\Models\RecurringExpense;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\SupplierPurchase;
use App\Models\Tenant;
use App\Models\TenantRole;
use App\Models\User;
use App\Services\StockReportGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function lfTenant(string $name): Tenant
{
    return Tenant::create([
        'name' => $name,
        'slug' => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function lfBranch(Tenant $tenant): Branch
{
    return Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);
}

function lfAdmin(Tenant $tenant): User
{
    TenantRole::ensureSystemRoles($tenant->id);

    return User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => lfBranch($tenant)->id,
        'name' => 'Logic Admin',
        'email' => 'lf-' . uniqid() . '@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
}

function lfProduct(Tenant $tenant, float $stockQty = 0, ?float $batchQty = null, float $price = 500, float $cost = 300): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name' => 'Logic Product ' . uniqid(),
        'sku' => 'SKU-' . uniqid(),
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'price' => $price,
        'selling_price' => $price,
        'cost_price' => $cost,
        'min_stock' => 5,
        'status' => 1,
        'expiry_applicable' => 0,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => $stockQty, 'quantity' => $stockQty, 'stock_type' => 'in', 'cost_per_unit' => $cost]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    if ($batchQty !== null) {
        $batch = new StockBatch([
            'product_id' => $product->id,
            'stock_id' => $stock->id,
            'batch_number' => 'B-' . uniqid(),
            'expiry_date' => now()->addYear(),
            'quantity' => $batchQty,
            'remaining_quantity' => $batchQty,
            'cost_per_unit' => $cost,
            'status' => $batchQty > 0 ? 'active' : 'depleted',
        ]);
        $batch->tenant_id = $tenant->id;
        $batch->save();
    }

    return $product;
}

function lfSupplier(Tenant $tenant): Supplier
{
    $supplier = new Supplier(['name' => 'Logic Supplier ' . uniqid()]);
    $supplier->tenant_id = $tenant->id;
    $supplier->save();

    return $supplier;
}

function lfPurchasePayload(Supplier $supplier, Product $product, string $invoice, float $qty = 10, float $cost = 100, string $status = 'received', float $discount = 0): array
{
    return [
        'supplier_id' => $supplier->id,
        'invoice_no' => $invoice,
        'purchase_date' => now()->format('Y-m-d'),
        'discount' => $discount,
        'tax' => 0,
        'shipping_cost' => 0,
        'payment_status' => 'unpaid',
        'status' => $status,
        'products' => [[
            'product_id' => (string) $product->id,
            'quantity' => $qty,
            'cost_price' => $cost,
            'profit_margin' => 0,
            'selling_price' => (float) $product->price,
            'barcode' => null,
            'expiry_date' => now()->addYear()->format('Y-m-d'),
        ]],
    ];
}

function lfCreatePurchase(User $admin, Supplier $supplier, Product $product, string $invoice, float $qty = 10, float $cost = 100, string $status = 'received'): SupplierPurchase
{
    test()->actingAs($admin)
        ->post(route('supplier-purchases.store'), lfPurchasePayload($supplier, $product, $invoice, $qty, $cost, $status))
        ->assertRedirect(route('supplier-purchases.index'));

    return SupplierPurchase::withoutGlobalScope('tenant')->where('invoice_no', $invoice)->where('tenant_id', $admin->tenant_id)->firstOrFail();
}

function lfOrder(Tenant $tenant, User $user, Product $product, float $qty, float $price, $createdAt = null, ?Customer $customer = null): Order
{
    $createdAt = $createdAt ?: now();
    $order = (new Order())->forceFill([
        'tenant_id' => $tenant->id,
        'branch_id' => $user->branch_id,
        'user_id' => $user->id,
        'customer_id' => $customer?->id,
        'total_amount' => $qty * $price,
        'paid_amount' => $qty * $price,
        'remaining_balance' => 0,
        'payment_type' => 'cash',
        'payment_method' => 'cash',
        'status' => 'completed',
        'order_date' => $createdAt,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ]);
    $order->save();

    (new OrderItem())->forceFill([
        'tenant_id' => $tenant->id,
        'branch_id' => $user->branch_id,
        'order_id' => $order->id,
        'product_id' => $product->id,
        'quantity' => $qty,
        'price' => $price,
        'total' => $qty * $price,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ])->save();

    return $order;
}

test('cancelled purchase adds no stock and discount cannot exceed subtotal', function () {
    $tenant = lfTenant('Cancelled Purchase Mart');
    $admin = lfAdmin($tenant);
    $supplier = lfSupplier($tenant);
    $product = lfProduct($tenant, 0, null);

    $purchase = lfCreatePurchase($admin, $supplier, $product, 'INV-CANCEL-1', 10, 100, 'cancelled');

    expect((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(0.0)
        ->and(StockBatch::where('product_id', $product->id)->count())->toBe(0)
        ->and($purchase->status)->toBe('cancelled');

    $this->actingAs($admin)
        ->post(route('supplier-purchases.store'), lfPurchasePayload($supplier, $product, 'INV-DISC-1', 2, 100, 'received', 500))
        ->assertSessionHasErrors('discount');

    expect(SupplierPurchase::withoutGlobalScope('tenant')->where('invoice_no', 'INV-DISC-1')->exists())->toBeFalse();
});

test('purchase invoice numbers are unique per tenant, not globally', function () {
    $tenantA = lfTenant('Invoice A Mart');
    $adminA = lfAdmin($tenantA);
    $supplierA = lfSupplier($tenantA);
    $productA = lfProduct($tenantA);

    $tenantB = lfTenant('Invoice B Mart');
    $adminB = lfAdmin($tenantB);
    $supplierB = lfSupplier($tenantB);
    $productB = lfProduct($tenantB);

    lfCreatePurchase($adminA, $supplierA, $productA, 'INV-SHARED-1');
    lfCreatePurchase($adminB, $supplierB, $productB, 'INV-SHARED-1');

    expect(SupplierPurchase::withoutGlobalScope('tenant')->where('invoice_no', 'INV-SHARED-1')->count())->toBe(2);

    $this->actingAs($adminA)
        ->post(route('supplier-purchases.store'), lfPurchasePayload($supplierA, $productA, 'INV-SHARED-1'))
        ->assertSessionHasErrors('invoice_no');
});

test('purchase edit is blocked after its batch stock is consumed', function () {
    $tenant = lfTenant('Consumed Purchase Mart');
    $admin = lfAdmin($tenant);
    $supplier = lfSupplier($tenant);
    $product = lfProduct($tenant, 0, null);
    $purchase = lfCreatePurchase($admin, $supplier, $product, 'INV-CONSUMED-1', 10, 100);

    $batch = StockBatch::where('product_id', $product->id)->firstOrFail();
    $batch->remaining_quantity = 7;
    $batch->save();
    Stock::where('product_id', $product->id)->update(['current_stock' => 7, 'quantity' => 7]);

    $this->actingAs($admin)
        ->put(route('supplier-purchases.update', $purchase->id), lfPurchasePayload($supplier, $product, 'INV-CONSUMED-1', 20, 100))
        ->assertSessionHasErrors('products');

    expect((float) $purchase->items()->first()->quantity)->toBe(10.0)
        ->and((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(7.0);
});

test('completed purchase return deducts stock and batch and is capped by purchased quantity', function () {
    $tenant = lfTenant('Purchase Return Mart');
    $admin = lfAdmin($tenant);
    $supplier = lfSupplier($tenant);
    $product = lfProduct($tenant, 0, null);
    $purchase = lfCreatePurchase($admin, $supplier, $product, 'INV-RET-1', 10, 100);

    $payload = [
        'supplier_purchase_id' => $purchase->id,
        'supplier_id' => $supplier->id,
        'product_id' => $product->id,
        'quantity' => 4,
        'price' => 999,
        'return_date' => now()->format('Y-m-d'),
        'status' => 'completed',
    ];

    $this->actingAs($admin)->post(route('purchase-returns.store'), $payload)->assertRedirect();

    $return = PurchaseReturn::firstOrFail();
    expect((float) $return->price)->toBe(100.0)
        ->and((float) $return->total_amount)->toBe(400.0)
        ->and((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(6.0)
        ->and((float) StockBatch::where('product_id', $product->id)->value('remaining_quantity'))->toBe(6.0);

    $payload['quantity'] = 7;
    $this->actingAs($admin)->post(route('purchase-returns.store'), $payload)->assertSessionHasErrors('quantity');
    expect((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(6.0);
});

test('stock adjustment delete reverses only its delta and restores batches', function () {
    $tenant = lfTenant('Adjustment Mart');
    $admin = lfAdmin($tenant);
    $product = lfProduct($tenant, 10, 10);

    $this->actingAs($admin)->post(route('stock_adjustments.store'), [
        'product_id' => $product->id,
        'actual_quantity' => 15,
        'reason' => 'Count correction',
        'date' => now()->format('Y-m-d'),
    ])->assertRedirect(route('stock_adjustments.index'));

    expect((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(15.0)
        ->and((float) StockBatch::where('product_id', $product->id)->sum('remaining_quantity'))->toBe(15.0);

    $adjustment = StockAdjustment::firstOrFail();
    $this->actingAs($admin)->delete(route('stock_adjustments.destroy', $adjustment->id))->assertRedirect(route('stock_adjustments.index'));

    expect((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(10.0)
        ->and((float) StockBatch::where('product_id', $product->id)->sum('remaining_quantity'))->toBe(10.0);
});

test('stock out rejects insufficient stock and deducts current stock plus batches', function () {
    $tenant = lfTenant('Stock Out Mart');
    $admin = lfAdmin($tenant);
    $product = lfProduct($tenant, 5, 5);

    $this->actingAs($admin)->post(route('stock_outs.store'), [
        'product_id' => $product->id,
        'quantity' => 9,
        'date' => now()->format('Y-m-d'),
        'reason' => 'Damage',
    ])->assertSessionHasErrors('quantity');

    $this->actingAs($admin)->post(route('stock_outs.store'), [
        'product_id' => $product->id,
        'quantity' => 2,
        'date' => now()->format('Y-m-d'),
        'reason' => 'Damage',
    ])->assertRedirect(route('stock_outs.index'));

    expect((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(3.0)
        ->and((float) StockBatch::where('product_id', $product->id)->value('remaining_quantity'))->toBe(3.0);
});

test('sale return is capped by sold quantity and restored stock becomes sellable in batches', function () {
    $tenant = lfTenant('Sale Return Mart');
    $admin = lfAdmin($tenant);
    $product = lfProduct($tenant, 0, 0);
    StockBatch::where('product_id', $product->id)->update(['quantity' => 5, 'remaining_quantity' => 0, 'status' => 'depleted']);
    lfOrder($tenant, $admin, $product, 5, 500);

    $this->actingAs($admin)->postJson(route('sale-returns.store'), [
        'items' => json_encode([['id' => $product->id, 'qty' => 6, 'price' => 1]]),
    ])->assertStatus(422);

    $this->actingAs($admin)->postJson(route('sale-returns.store'), [
        'items' => json_encode([['id' => $product->id, 'qty' => 5, 'price' => 1]]),
    ])->assertOk()->assertJson(['success' => true]);

    expect((float) Stock::where('product_id', $product->id)->value('current_stock'))->toBe(5.0)
        ->and((float) StockBatch::where('product_id', $product->id)->sum('remaining_quantity'))->toBe(5.0);
});

test('recurring expense command generates due occurrences once', function () {
    $tenant = lfTenant('Recurring Mart');
    $admin = lfAdmin($tenant);

    $category = new ExpenseCategory(['name' => 'Rent', 'code' => 'RENT-' . uniqid(), 'status' => true]);
    $category->tenant_id = $tenant->id;
    $category->save();

    $recurring = new RecurringExpense([
        'expense_category_id' => $category->id,
        'amount' => 1000,
        'start_date' => '2026-01-15',
        'end_date' => null,
        'frequency' => 'monthly',
        'status' => true,
        'description' => 'Monthly rent',
    ]);
    $recurring->tenant_id = $tenant->id;
    $recurring->branch_id = $admin->branch_id;
    $recurring->save();

    $this->artisan('expenses:generate-recurring', ['--date' => '2026-03-20'])->assertExitCode(0);
    $this->artisan('expenses:generate-recurring', ['--date' => '2026-03-20'])->assertExitCode(0);

    $expenses = Expense::withoutGlobalScope('tenant')->where('recurring_expense_id', $recurring->id)->orderBy('expense_date')->get();
    expect($expenses->count())->toBe(3)
        ->and($expenses->pluck('expense_date')->map(fn ($d) => $d->format('Y-m-d'))->all())->toBe(['2026-01-15', '2026-02-15', '2026-03-15'])
        ->and($expenses->every(fn ($e) => $e->user_id === $admin->id))->toBeTrue();
});

test('history delete guards protect customers products suppliers and categories', function () {
    $tenant = lfTenant('Delete Guard Mart');
    $admin = lfAdmin($tenant);
    $product = lfProduct($tenant, 10, 10);
    $supplier = lfSupplier($tenant);
    lfCreatePurchase($admin, $supplier, $product, 'INV-GUARD-1', 5, 100);

    $customer = new Customer(['name' => 'Guard Customer']);
    $customer->tenant_id = $tenant->id;
    $customer->save();
    lfOrder($tenant, $admin, $product, 1, 500, now(), $customer);

    $this->actingAs($admin)->delete(route('customers.destroy', $customer->id))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('products.destroy', $product->id))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('suppliers.destroy', $supplier->id))->assertSessionHas('error');
    $this->actingAs($admin)->delete(route('product-categories.destroy', $product->category_id))->assertSessionHas('error');

    expect(Customer::withoutGlobalScope('tenant')->whereKey($customer->id)->exists())->toBeTrue()
        ->and(Product::withoutGlobalScope('tenant')->whereKey($product->id)->exists())->toBeTrue()
        ->and(Supplier::withoutGlobalScope('tenant')->whereKey($supplier->id)->exists())->toBeTrue()
        ->and(ProductCategory::withoutGlobalScope('tenant')->whereKey($product->category_id)->exists())->toBeTrue();
});

test('team permission alone cannot assign the admin role', function () {
    $tenant = lfTenant('Team Guard Mart');
    $admin = lfAdmin($tenant);
    TenantRole::ensureSystemRoles($tenant->id);
    $adminRole = TenantRole::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('slug', 'admin')->firstOrFail();

    $teamRole = TenantRole::create([
        'tenant_id' => $tenant->id,
        'name' => 'Team Only',
        'slug' => 'team-only-' . uniqid(),
        'permissions' => ['dashboard', 'team'],
        'is_system' => false,
    ]);

    $manager = User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => $admin->branch_id,
        'name' => 'Team Manager',
        'email' => 'team-' . uniqid() . '@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'manager',
        'role_id' => $teamRole->id,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($manager)->post(route('team.users.store'), [
        'name' => 'Escalated User',
        'email' => 'esc-' . uniqid() . '@example.com',
        'password' => 'secret123',
        'branch_id' => $admin->branch_id,
        'role_id' => $adminRole->id,
    ])->assertSessionHasErrors('role_id');

    expect(User::where('name', 'Escalated User')->exists())->toBeFalse();
});

test('product image upload rejects non-images and stores valid images with random names', function () {
    Storage::fake('public');
    $tenant = lfTenant('Image Mart');
    $admin = lfAdmin($tenant);
    $product = lfProduct($tenant);

    $base = [
        'name' => 'Image Product',
        'sku' => 'IMG-' . uniqid(),
        'category_id' => $product->category_id,
        'unit_id' => $product->unit_id,
        'price' => 100,
        'status' => 1,
    ];

    $this->actingAs($admin)->post(route('products.store'), array_merge($base, [
        'image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
    ]))->assertSessionHasErrors('image');

    $this->actingAs($admin)->post(route('products.store'), array_merge($base, [
        'sku' => 'IMG-' . uniqid(),
        'image' => UploadedFile::fake()->image('My Photo.jpg', 20, 20),
    ]))->assertRedirect(route('products.index'));

    $created = Product::where('name', 'Image Product')->firstOrFail();
    expect($created->image)->toStartWith('products/')
        ->and($created->image)->not->toContain('My')
        ->and(Storage::disk('public')->exists($created->image))->toBeTrue();
});

test('tenant brand tagline does not leak the global tagline', function () {
    $tenant = lfTenant('Tagline Mart');
    SiteSetting::setForTenant(null, ['brand_tagline' => 'Global Tagline Should Not Leak']);

    expect(SiteSetting::brandContext($tenant->id)['tagline'])->toBe('');

    SiteSetting::setForTenant($tenant->id, ['brand_tagline' => 'Tenant Own Tagline']);
    expect(SiteSetting::brandContext($tenant->id)['tagline'])->toBe('Tenant Own Tagline');
});

test('trading report purchase due subtracts returns and supplier payments', function () {
    $tenant = lfTenant('Trading Mart');
    $admin = lfAdmin($tenant);
    $supplier = lfSupplier($tenant);
    $product = lfProduct($tenant, 0, null);
    $purchase = lfCreatePurchase($admin, $supplier, $product, 'INV-TRADE-1', 10, 100);

    $return = new PurchaseReturn([
        'supplier_purchase_id' => $purchase->id,
        'supplier_id' => $supplier->id,
        'product_id' => $product->id,
        'quantity' => 1,
        'price' => 100,
        'total_amount' => 100,
        'return_date' => now(),
        'status' => 'completed',
    ]);
    $return->tenant_id = $tenant->id;
    $return->save();

    $payment = new SupplierPayment([
        'supplier_id' => $supplier->id,
        'amount' => 400,
        'payment_date' => now(),
    ]);
    $payment->tenant_id = $tenant->id;
    $payment->save();

    $this->actingAs($admin)->get(route('trading-report'))
        ->assertOk()
        ->assertViewHas('totalPurchase', 1000.0)
        ->assertViewHas('purchaseDue', 500.0)
        ->assertViewHas('overallDue', -500.0);
});

test('sales report includes the whole end date and completed orders only', function () {
    $tenant = lfTenant('Sales Report Mart');
    $admin = lfAdmin($tenant);
    $product = lfProduct($tenant, 50, 50);
    $day = now()->subDays(2)->startOfDay();

    lfOrder($tenant, $admin, $product, 2, 500, $day->copy()->setTime(15, 30));

    $this->actingAs($admin)->get(route('reports.sales', ['from' => $day->format('Y-m-d'), 'to' => $day->format('Y-m-d')]))
        ->assertOk()
        ->assertViewHas('totalSales', 1000.0);
});

test('stock report includes purchase returns and adjustments in movements', function () {
    $tenant = lfTenant('Stock Movement Mart');
    $admin = lfAdmin($tenant);
    $supplier = lfSupplier($tenant);
    $product = lfProduct($tenant, 0, null);
    $purchase = lfCreatePurchase($admin, $supplier, $product, 'INV-MOVE-1', 10, 100);

    $this->actingAs($admin)->post(route('purchase-returns.store'), [
        'supplier_purchase_id' => $purchase->id,
        'supplier_id' => $supplier->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'price' => 100,
        'return_date' => now()->format('Y-m-d'),
        'status' => 'completed',
    ])->assertRedirect();

    $this->actingAs($admin)->post(route('stock_adjustments.store'), [
        'product_id' => $product->id,
        'actual_quantity' => 9,
        'reason' => 'Found one extra',
        'date' => now()->format('Y-m-d'),
    ])->assertRedirect(route('stock_adjustments.index'));

    $data = app(StockReportGenerator::class)->calculateReportData($tenant->id, now()->startOfMonth()->format('Y-m-d'), now()->endOfMonth()->format('Y-m-d'));
    $item = collect($data)->firstWhere('product_id', $product->id);

    expect((float) $item['stock_in'])->toBe(11.0)
        ->and((float) $item['stock_out'])->toBe(2.0)
        ->and((float) $item['closing'])->toBe(9.0)
        ->and((float) $item['purchase_value'])->toBe(1100.0);
});
