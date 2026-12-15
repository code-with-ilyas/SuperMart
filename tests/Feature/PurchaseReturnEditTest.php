<?php

use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\PurchaseReturn;
use App\Models\Stock;
use App\Models\StockBatch;
use App\Models\Supplier;
use App\Models\SupplierPurchase;
use App\Models\Tenant;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Phase 4 — Purchase return edit (stock/batch/due stay symmetric)
|--------------------------------------------------------------------------
*/

function preTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function preAdmin(Tenant $tenant): User
{
    TenantRole::ensureSystemRoles($tenant->id);
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Return Edit Admin',
        'email'             => 'pre-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function preProduct(Tenant $tenant): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => 'PRE Soap ' . uniqid(),
        'sku'           => 'SKU-' . uniqid(),
        'category_id'   => $category->id,
        'unit_id'       => $unit->id,
        'price'         => 500,
        'selling_price' => 500,
        'cost_price'    => 100,
        'min_stock'     => 5,
        'status'        => 1,
        'expiry_applicable' => 0,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => 0, 'quantity' => 0, 'stock_type' => 'in', 'cost_per_unit' => 100]);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    return $product;
}

function preSupplier(Tenant $tenant): Supplier
{
    $supplier = new Supplier(['name' => 'PRE Supplier ' . uniqid()]);
    $supplier->tenant_id = $tenant->id;
    $supplier->save();

    return $supplier;
}

function prePurchase(User $admin, Supplier $supplier, Product $product, string $invoice, float $qty = 10, string $status = 'received'): SupplierPurchase
{
    test()->actingAs($admin)->post(route('supplier-purchases.store'), [
        'supplier_id'   => $supplier->id,
        'invoice_no'    => $invoice,
        'purchase_date' => now()->format('Y-m-d'),
        'discount'      => 0,
        'tax'           => 0,
        'shipping_cost' => 0,
        'payment_status' => 'unpaid',
        'status'        => $status,
        'products'      => [[
            'product_id'    => (string) $product->id,
            'quantity'      => $qty,
            'cost_price'    => 100,
            'profit_margin' => 0,
            'selling_price' => 500,
            'barcode'       => null,
            'expiry_date'   => now()->addYear()->format('Y-m-d'),
        ]],
    ])->assertRedirect(route('supplier-purchases.index'));

    return SupplierPurchase::withoutGlobalScope('tenant')
        ->where('invoice_no', $invoice)->where('tenant_id', $admin->tenant_id)->firstOrFail();
}

function preReturnPayload(SupplierPurchase $purchase, Supplier $supplier, Product $product, float $qty, string $status = 'completed'): array
{
    return [
        'supplier_purchase_id' => $purchase->id,
        'supplier_id'          => $supplier->id,
        'product_id'           => $product->id,
        'quantity'             => $qty,
        'price'                => 100,
        'return_date'          => now()->format('Y-m-d'),
        'status'               => $status,
        'reason'               => 'Damaged',
    ];
}

function preCreateReturn(User $admin, SupplierPurchase $purchase, Supplier $supplier, Product $product, float $qty, string $status = 'completed'): PurchaseReturn
{
    test()->actingAs($admin)
        ->from(route('purchase-returns.index'))
        ->post(route('purchase-returns.store'), preReturnPayload($purchase, $supplier, $product, $qty, $status))
        ->assertSessionHasNoErrors();

    return PurchaseReturn::withoutGlobalScope('tenant')->where('tenant_id', $admin->tenant_id)->latest('id')->firstOrFail();
}

function preStockQty(Product $product): float
{
    return (float) Stock::withoutGlobalScope('tenant')->where('product_id', $product->id)->value('current_stock');
}

function preBatchQty(Product $product): float
{
    return (float) StockBatch::withoutGlobalScope('tenant')->where('product_id', $product->id)->sum('remaining_quantity');
}

test('editing a purchase return quantity adjusts stock, batches and total symmetrically', function () {
    $tenant   = preTenant('Return Edit Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-EDIT', 10, 'received');

    expect(preStockQty($product))->toBe(10.0);

    $return = preCreateReturn($admin, $purchase, $supplier, $product, 3);
    expect(preStockQty($product))->toBe(7.0)
        ->and(preBatchQty($product))->toBe(7.0)
        ->and((float) $return->total_amount)->toBe(300.0);

    // Edit page renders with the returnable hint.
    $this->actingAs($admin)->get(route('purchase-returns.edit', $return->id))
        ->assertOk()
        ->assertSee('Edit Purchase Return')
        ->assertSee('MAX RETURNABLE NOW');

    // 3 → 5: two more units leave stock.
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 5))
        ->assertRedirect(route('purchase-returns.index'))
        ->assertSessionHasNoErrors();

    $return->refresh();
    expect((float) $return->quantity)->toBe(5.0)
        ->and((float) $return->total_amount)->toBe(500.0)
        ->and(preStockQty($product))->toBe(5.0)
        ->and(preBatchQty($product))->toBe(5.0);

    // 5 → 2: three units come back.
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 2))
        ->assertSessionHasNoErrors();

    expect((float) $return->fresh()->total_amount)->toBe(200.0)
        ->and(preStockQty($product))->toBe(8.0)
        ->and(preBatchQty($product))->toBe(8.0);
});

test('editing beyond the returnable cap is rejected and stock is untouched', function () {
    $tenant   = preTenant('Return Cap Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-CAP', 10, 'received');

    $return = preCreateReturn($admin, $purchase, $supplier, $product, 3);
    preCreateReturn($admin, $purchase, $supplier, $product, 4); // total returned 7 of 10

    expect(preStockQty($product))->toBe(3.0);

    // First return may grow to at most 10 − 4 = 6; 7 must be rejected.
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 7))
        ->assertSessionHasErrors('quantity');

    expect((float) $return->fresh()->quantity)->toBe(3.0)
        ->and(preStockQty($product))->toBe(3.0)
        ->and(preBatchQty($product))->toBe(3.0);

    // Growing to exactly 6 is allowed (own quantity added back to the cap).
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 6))
        ->assertSessionHasNoErrors();

    expect(preStockQty($product))->toBe(0.0);
});

test('status transitions on edit move stock both ways', function () {
    $tenant   = preTenant('Return Status Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-STATUS', 10, 'received');

    $return = preCreateReturn($admin, $purchase, $supplier, $product, 4);
    expect(preStockQty($product))->toBe(6.0);

    // completed → pending: stock comes back.
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 4, 'pending'))
        ->assertSessionHasNoErrors();

    expect($return->fresh()->status)->toBe('pending')
        ->and(preStockQty($product))->toBe(10.0)
        ->and(preBatchQty($product))->toBe(10.0);

    // pending → completed with a new quantity: stock leaves again.
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 6, 'completed'))
        ->assertSessionHasNoErrors();

    expect($return->fresh()->status)->toBe('completed')
        ->and(preStockQty($product))->toBe(4.0)
        ->and(preBatchQty($product))->toBe(4.0);
});

test('a return cannot be completed on a pending purchase through edit (Phase 3 guard)', function () {
    $tenant   = preTenant('Return Pending Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-PENDING', 10, 'pending');

    // Pending return on a pending purchase is allowed (no stock effect).
    $return = preCreateReturn($admin, $purchase, $supplier, $product, 2, 'pending');
    expect(preStockQty($product))->toBe(0.0);

    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 2, 'completed'))
        ->assertSessionHasErrors('supplier_purchase_id');

    expect($return->fresh()->status)->toBe('pending')
        ->and(preStockQty($product))->toBe(0.0);
});

test('editing a return whose stock was already sold is blocked by the consumed-batch guard', function () {
    $tenant   = preTenant('Return Consumed Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-CONSUMED', 10, 'received');

    $return = preCreateReturn($admin, $purchase, $supplier, $product, 3);
    expect(preStockQty($product))->toBe(7.0);

    // Sell 6 of the remaining 7 — only 1 unit of this purchase is left.
    $this->actingAs($admin)->postJson(route('pos.store'), [
        'total'          => 3000,
        'items'          => json_encode([['id' => $product->id, 'qty' => 6]]),
        'customer_id'    => null,
        'paid_amount'    => 3000,
        'payment_type'   => 'cash',
    ])->assertOk();

    expect(preStockQty($product))->toBe(1.0)
        ->and(preBatchQty($product))->toBe(1.0);

    // Growing the return 3 → 5 needs 5 units on hand (1 + 3 restored = 4) → blocked, fully rolled back.
    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 5))
        ->assertSessionHasErrors('quantity');

    expect((float) $return->fresh()->quantity)->toBe(3.0)
        ->and(preStockQty($product))->toBe(1.0)
        ->and(preBatchQty($product))->toBe(1.0);
});

test('purchase return edit is tenant isolated', function () {
    $tenant   = preTenant('Return Owner Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-ISO', 10, 'received');
    $return   = preCreateReturn($admin, $purchase, $supplier, $product, 2);

    $otherTenant = preTenant('Return Other Mart');
    $otherAdmin  = preAdmin($otherTenant);

    $this->actingAs($otherAdmin)->get(route('purchase-returns.edit', $return->id))->assertNotFound();

    $this->actingAs($otherAdmin)
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 5))
        ->assertNotFound();

    expect((float) $return->fresh()->quantity)->toBe(2.0);
});

test('deleting an edited return restores stock fully and supplier due follows the edited total', function () {
    $tenant   = preTenant('Return Delete Mart');
    $admin    = preAdmin($tenant);
    $product  = preProduct($tenant);
    $supplier = preSupplier($tenant);
    $purchase = prePurchase($admin, $supplier, $product, 'INV-PRE-DELETE', 10, 'received');

    $return = preCreateReturn($admin, $purchase, $supplier, $product, 3);

    $this->actingAs($admin)
        ->from(route('purchase-returns.edit', $return->id))
        ->put(route('purchase-returns.update', $return->id), preReturnPayload($purchase, $supplier, $product, 5))
        ->assertSessionHasNoErrors();

    // Supplier payable = purchases − returns − payments; the edited
    // return total (500) is what the trading report subtracts.
    $returnedTotal = (float) PurchaseReturn::withoutGlobalScope('tenant')
        ->where('tenant_id', $tenant->id)->where('status', 'completed')->sum('total_amount');
    expect($returnedTotal)->toBe(500.0);

    $this->actingAs($admin)->get(route('trading-report'))->assertOk();

    $this->actingAs($admin)
        ->from(route('purchase-returns.index'))
        ->delete(route('purchase-returns.destroy', $return->id))
        ->assertSessionHasNoErrors();

    expect(PurchaseReturn::withoutGlobalScope('tenant')->where('id', $return->id)->exists())->toBeFalse()
        ->and(preStockQty($product))->toBe(10.0)
        ->and(preBatchQty($product))->toBe(10.0);
});
