<?php

use App\Models\Branch;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Models\Tenant;
use App\Models\TenantRole;
use App\Models\User;
use App\Services\StockReportGenerator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function p3Tenant(string $name): Tenant
{
    return Tenant::create([
        'name' => $name,
        'slug' => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function p3Admin(Tenant $tenant): User
{
    TenantRole::ensureSystemRoles($tenant->id);
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id' => $tenant->id,
        'branch_id' => $branch->id,
        'name' => 'Phase3 Admin',
        'email' => 'p3-' . uniqid() . '@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);
}

function p3Product(Tenant $tenant, float $stockQty = 0, float $minStock = 5, bool $withBatch = false, string $name = ''): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name' => $name !== '' ? $name : 'Phase3 Product ' . uniqid(),
        'sku' => 'SKU-' . uniqid(),
        'category_id' => $category->id,
        'unit_id' => $unit->id,
        'price' => 500,
        'selling_price' => 500,
        'cost_price' => 300,
        'min_stock' => $minStock,
        'status' => 1,
        'expiry_applicable' => 0,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => $stockQty, 'quantity' => $stockQty, 'stock_type' => 'in', 'cost_per_unit' => 300]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    if ($withBatch && $stockQty > 0) {
        $batch = new StockBatch([
            'product_id' => $product->id,
            'stock_id' => $stock->id,
            'batch_number' => 'B-' . uniqid(),
            'expiry_date' => now()->addYear(),
            'quantity' => $stockQty,
            'remaining_quantity' => $stockQty,
            'cost_per_unit' => 300,
            'status' => 'active',
        ]);
        $batch->tenant_id = $tenant->id;
        $batch->save();
    }

    return $product;
}

function p3Supplier(Tenant $tenant): Supplier
{
    $supplier = new Supplier(['name' => 'Phase3 Supplier ' . uniqid()]);
    $supplier->tenant_id = $tenant->id;
    $supplier->save();

    return $supplier;
}

function p3PurchasePayload(Supplier $supplier, Product $product, string $invoice, float $qty = 10, float $cost = 100, string $status = 'pending'): array
{
    return [
        'supplier_id' => $supplier->id,
        'invoice_no' => $invoice,
        'purchase_date' => now()->format('Y-m-d'),
        'discount' => 0,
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

function p3CreatePurchase(User $admin, Supplier $supplier, Product $product, string $invoice, float $qty = 10, string $status = 'pending'): SupplierPurchase
{
    test()->actingAs($admin)
        ->post(route('supplier-purchases.store'), p3PurchasePayload($supplier, $product, $invoice, $qty, 100, $status))
        ->assertRedirect(route('supplier-purchases.index'));

    return SupplierPurchase::withoutGlobalScope('tenant')->where('invoice_no', $invoice)->where('tenant_id', $admin->tenant_id)->firstOrFail();
}

function p3StockQty(Product $product): float
{
    return (float) Stock::withoutGlobalScope('tenant')->where('product_id', $product->id)->value('current_stock');
}

test('stock adjustment show page renders and is tenant isolated', function () {
    $tenant = p3Tenant('Adjustment Mart');
    $admin = p3Admin($tenant);
    $product = p3Product($tenant, 20);

    $this->actingAs($admin)->post(route('stock_adjustments.store'), [
        'product_id' => $product->id,
        'actual_quantity' => 17,
        'reason' => 'Damaged',
        'date' => now()->format('Y-m-d'),
    ])->assertRedirect(route('stock_adjustments.index'));

    $adjustment = StockAdjustment::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->firstOrFail();

    $this->actingAs($admin)
        ->get(route('stock_adjustments.show', $adjustment->id))
        ->assertOk()
        ->assertSee($product->name)
        ->assertSee('Damaged');

    $otherTenant = p3Tenant('Other Mart');
    $otherAdmin = p3Admin($otherTenant);

    $this->actingAs($otherAdmin)
        ->get(route('stock_adjustments.show', $adjustment->id))
        ->assertNotFound();
});

test('low stock uses one rule (product min_stock) on dashboard and low stock page', function () {
    $tenant = p3Tenant('Low Stock Mart');
    $admin = p3Admin($tenant);

    // min_stock = 2, stock = 5: old dashboard rule (<= 10) alerted, new rule must not.
    $product = p3Product($tenant, 5, 2, false, 'LowStockProbeXYZ');

    expect($product->stock->fresh()->isLowStock())->toBeFalse();

    $this->actingAs($admin)->get(route('low_stock.index'))->assertOk()->assertDontSee('LowStockProbeXYZ');
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertDontSee('LowStockProbeXYZ');

    // Drop stock to the threshold: both screens must alert now.
    $product->stock->update(['current_stock' => 2, 'quantity' => 2]);

    expect($product->stock->fresh()->isLowStock())->toBeTrue();

    $this->actingAs($admin)->get(route('low_stock.index'))->assertOk()->assertSee('LowStockProbeXYZ');
    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('LowStockProbeXYZ');
});

test('pos payment_type is normalized to lowercase and invalid values are rejected', function () {
    $tenant = p3Tenant('Payment Type Mart');
    $admin = p3Admin($tenant);
    $product = p3Product($tenant, 50, 5, true);

    $payload = [
        'total' => 1000,
        'items' => json_encode([['id' => $product->id, 'qty' => 2, 'price' => 500]]),
        'customer_id' => null,
        'paid_amount' => 1000,
        'remaining_balance' => 0,
        'payment_type' => 'Cash',
    ];

    $this->actingAs($admin)->postJson(route('pos.store'), $payload)->assertSuccessful();

    $order = Order::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->latest('id')->firstOrFail();
    expect($order->payment_type)->toBe('cash')
        ->and($order->payment_method)->toBe('cash');

    $payload['payment_type'] = 'xyz';
    $this->actingAs($admin)->postJson(route('pos.store'), $payload)->assertStatus(422);
});

test('pending purchase adds no stock and mark received adds it', function () {
    $tenant = p3Tenant('Pending Purchase Mart');
    $admin = p3Admin($tenant);
    $supplier = p3Supplier($tenant);
    $product = p3Product($tenant, 0);

    $purchase = p3CreatePurchase($admin, $supplier, $product, 'INV-P3-PENDING', 10, 'pending');

    expect(p3StockQty($product))->toBe(0.0)
        ->and(StockBatch::withoutGlobalScope('tenant')->where('supplier_reference', 'INV-P3-PENDING')->count())->toBe(0);

    $this->actingAs($admin)
        ->post(route('supplier-purchases.mark-received', $purchase->id))
        ->assertRedirect(route('supplier-purchases.index'));

    $purchase->refresh();
    expect($purchase->status)->toBe('received')
        ->and(p3StockQty($product))->toBe(10.0)
        ->and(StockBatch::withoutGlobalScope('tenant')->where('supplier_reference', 'INV-P3-PENDING')->count())->toBe(1);
});

test('received purchase cancelled through update reverses stock', function () {
    $tenant = p3Tenant('Cancel Purchase Mart');
    $admin = p3Admin($tenant);
    $supplier = p3Supplier($tenant);
    $product = p3Product($tenant, 0);

    $purchase = p3CreatePurchase($admin, $supplier, $product, 'INV-P3-CANCEL', 10, 'received');
    expect(p3StockQty($product))->toBe(10.0);

    $this->actingAs($admin)
        ->put(route('supplier-purchases.update', $purchase->id), p3PurchasePayload($supplier, $product, 'INV-P3-CANCEL', 10, 100, 'cancelled'))
        ->assertRedirect(route('supplier-purchases.index'));

    expect(p3StockQty($product))->toBe(0.0)
        ->and(StockBatch::withoutGlobalScope('tenant')->where('supplier_reference', 'INV-P3-CANCEL')->count())->toBe(0);
});

test('consumed received purchase cannot be cancelled', function () {
    $tenant = p3Tenant('Consumed Purchase Mart');
    $admin = p3Admin($tenant);
    $supplier = p3Supplier($tenant);
    $product = p3Product($tenant, 0);

    $purchase = p3CreatePurchase($admin, $supplier, $product, 'INV-P3-CONSUMED', 10, 'received');

    // Sell 2 units so the purchase batch is partly consumed.
    $this->actingAs($admin)->postJson(route('pos.store'), [
        'total' => 1000,
        'items' => json_encode([['id' => $product->id, 'qty' => 2, 'price' => 500]]),
        'customer_id' => null,
        'paid_amount' => 1000,
        'remaining_balance' => 0,
        'payment_type' => 'cash',
    ])->assertSuccessful();

    expect(p3StockQty($product))->toBe(8.0);

    $this->actingAs($admin)
        ->put(route('supplier-purchases.update', $purchase->id), p3PurchasePayload($supplier, $product, 'INV-P3-CONSUMED', 10, 100, 'cancelled'))
        ->assertSessionHasErrors('products');

    expect(p3StockQty($product))->toBe(8.0)
        ->and($purchase->fresh()->status)->toBe('received');
});

test('legacy pending purchase with synced stock is not double-synced on mark received', function () {
    $tenant = p3Tenant('Legacy Purchase Mart');
    $admin = p3Admin($tenant);
    $supplier = p3Supplier($tenant);
    $product = p3Product($tenant, 0);

    $purchase = p3CreatePurchase($admin, $supplier, $product, 'INV-P3-LEGACY', 10, 'received');
    expect(p3StockQty($product))->toBe(10.0);

    // Simulate a pre-rule purchase: status pending but stock already synced.
    $purchase->forceFill(['status' => 'pending'])->save();

    $this->actingAs($admin)
        ->post(route('supplier-purchases.mark-received', $purchase->id))
        ->assertRedirect(route('supplier-purchases.index'));

    expect($purchase->fresh()->status)->toBe('received')
        ->and(p3StockQty($product))->toBe(10.0);
});

test('purchase return is blocked for pending purchase and works for received', function () {
    $tenant = p3Tenant('Purchase Return Mart');
    $admin = p3Admin($tenant);
    $supplier = p3Supplier($tenant);
    $product = p3Product($tenant, 0);

    $purchase = p3CreatePurchase($admin, $supplier, $product, 'INV-P3-RET', 10, 'pending');

    $returnPayload = [
        'supplier_purchase_id' => $purchase->id,
        'supplier_id' => $supplier->id,
        'product_id' => $product->id,
        'quantity' => 2,
        'price' => 100,
        'return_date' => now()->format('Y-m-d'),
        'status' => 'completed',
    ];

    $this->actingAs($admin)
        ->post(route('purchase-returns.store'), $returnPayload)
        ->assertSessionHasErrors('supplier_purchase_id');

    $this->actingAs($admin)->post(route('supplier-purchases.mark-received', $purchase->id));
    expect(p3StockQty($product))->toBe(10.0);

    $this->actingAs($admin)
        ->post(route('purchase-returns.store'), $returnPayload)
        ->assertSessionHasNoErrors();

    expect(p3StockQty($product))->toBe(8.0);
});

test('stock report ignores pending purchase stock-in until received', function () {
    $tenant = p3Tenant('Stock Report Pending Mart');
    $admin = p3Admin($tenant);
    $supplier = p3Supplier($tenant);
    $product = p3Product($tenant, 0);

    $purchase = p3CreatePurchase($admin, $supplier, $product, 'INV-P3-REPORT', 10, 'pending');

    $generator = app(StockReportGenerator::class);
    $from = now()->startOfMonth();
    $to = now()->endOfMonth();

    expect($generator->monthHasStockData($tenant->id, $from, $to))->toBeFalse();

    $this->actingAs($admin)->post(route('supplier-purchases.mark-received', $purchase->id));

    expect($generator->monthHasStockData($tenant->id, $from, $to))->toBeTrue();

    $data = $generator->calculateReportData($tenant->id, $from->format('Y-m-d'), $to->format('Y-m-d'));
    $item = collect($data)->firstWhere('product_id', $product->id);

    expect((float) $item['stock_in'])->toBe(10.0)
        ->and((float) $item['closing'])->toBe(10.0);
});

test('null-tenant user sees no tenant data while super admin and tenant admin do', function () {
    $tenant = p3Tenant('Scope Mart');
    $admin = p3Admin($tenant);
    p3Product($tenant, 5);

    $nullTenantUser = User::create([
        'tenant_id' => null,
        'branch_id' => null,
        'name' => 'No Tenant User',
        'email' => 'p3-null-' . uniqid() . '@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'admin',
        'email_verified_at' => now(),
    ]);

    $superAdmin = User::create([
        'tenant_id' => null,
        'branch_id' => null,
        'name' => 'Super Admin',
        'email' => 'p3-super-' . uniqid() . '@example.com',
        'password' => Hash::make('secret123'),
        'role' => 'super_admin',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($nullTenantUser);
    expect(Product::count())->toBe(0)
        ->and(Stock::count())->toBe(0);

    $this->actingAs($superAdmin);
    expect(Product::count())->toBeGreaterThan(0);

    $this->actingAs($admin);
    expect(Product::count())->toBe(1);
});

test('pos page uses the local placeholder image', function () {
    $tenant = p3Tenant('Placeholder Mart');
    $admin = p3Admin($tenant);
    p3Product($tenant, 5, 5, true);

    $this->actingAs($admin)
        ->get(route('pos.index'))
        ->assertOk()
        ->assertSee('product-placeholder.svg')
        ->assertDontSee('via.placeholder.com');
});
