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

function invTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function invCashier(Tenant $tenant): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Main Branch',
        'is_primary' => true,
    ]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Invoice Cashier',
        'email'             => 'inv-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function invProduct(Tenant $tenant): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => 'Invoice Milk 1L',
        'sku'           => 'SKU-' . uniqid(),
        'category_id'   => $category->id,
        'unit_id'       => $unit->id,
        'price'         => 250,
        'selling_price' => 250,
        'cost_price'    => 150,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => 50, 'quantity' => 50, 'stock_type' => 'in']);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    $batch = new StockBatch([
        'product_id'         => $product->id,
        'stock_id'           => $stock->id,
        'batch_number'       => 'B-' . uniqid(),
        'expiry_date'        => now()->addYear(),
        'quantity'           => 50,
        'remaining_quantity' => 50,
        'cost_per_unit'      => 150,
        'status'             => 'active',
    ]);
    $batch->tenant_id = $tenant->id;
    $batch->save();

    return $product;
}

function invOrderWithDue(Tenant $tenant, User $cashier): Order
{
    $product = invProduct($tenant);

    $customer = new Customer(['name' => 'Ledger Customer', 'phone' => '0300-9998877']);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    test()->actingAs($cashier)
        ->postJson(route('pos.store'), [
            'total'        => 500,
            'items'        => json_encode([['id' => $product->id, 'qty' => 2, 'price' => 250]]),
            'customer_id'  => $customer->id,
            'paid_amount'  => 200,
            'payment_type' => 'cash',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    return Order::latest('id')->first();
}

test('invoice dialog endpoint returns a professional branded invoice with due', function () {
    $tenant = invTenant('Invoice Mart');
    $cashier = invCashier($tenant);
    $order = invOrderWithDue($tenant, $cashier);

    $this->actingAs($cashier)
        ->get(route('pos.invoice', $order->id))
        ->assertOk()
        ->assertSee('SALES INVOICE')
        ->assertSee('Invoice Mart')
        ->assertSee('Invoice Milk 1L')
        ->assertSee('Ledger Customer')
        ->assertSee('Due (Baqaya)')
        ->assertSee('300.00');
});

test('invoice of another tenant is not accessible', function () {
    $tenantA = invTenant('Mart A');
    $cashierA = invCashier($tenantA);
    $order = invOrderWithDue($tenantA, $cashierA);

    $tenantB = invTenant('Mart B');
    $cashierB = invCashier($tenantB);

    $this->actingAs($cashierB)
        ->get(route('pos.invoice', $order->id))
        ->assertNotFound();

    $this->actingAs($cashierB)
        ->get(route('pos.print', $order->id))
        ->assertNotFound();
});

test('standalone print page shows the same professional invoice', function () {
    $tenant = invTenant('Print Mart');
    $cashier = invCashier($tenant);
    $order = invOrderWithDue($tenant, $cashier);

    $this->actingAs($cashier)
        ->get(route('pos.print', $order->id))
        ->assertOk()
        ->assertSee('SALES INVOICE')
        ->assertSee('Print Invoice');
});

test('POS page opens the invoice in a dialog, never in a new tab', function () {
    $tenant = invTenant('Dialog Mart');
    $cashier = invCashier($tenant);

    $this->actingAs($cashier)
        ->get(route('pos.index'))
        ->assertOk()
        ->assertSee('invoiceModal', false)
        ->assertSee('openInvoiceDialog', false)
        ->assertDontSee('window.open(`/pos/print/', false);
});

test('POS payment is inline in the cart panel — no payment popup', function () {
    $tenant = invTenant('Inline Mart');
    $cashier = invCashier($tenant);

    $response = $this->actingAs($cashier)
        ->get(route('pos.index'))
        ->assertOk()
        // Inline received box + always-visible summary live in the cart panel
        ->assertSee('cashReceivedInput', false)
        ->assertSee('inlineTotal', false)
        ->assertSee('inlineReceived', false)
        ->assertSee('dueCustomerWarning', false)
        ->assertSee('Received (Wasool)')
        ->assertSee('Due (Baqaya)')
        ->assertSee('Change (Wapas)')
        // The old payment modal is gone
        ->assertDontSee('paymentModal', false)
        ->assertDontSee('modalTotal', false)
        ->assertDontSee('Pay Now');

    // Small text-only action buttons: Draft / Cash / Complete, no icons inside
    $html = $response->getContent();
    foreach (['pos-btn-draft', 'pos-btn-cash', 'pos-btn-complete'] as $class) {
        expect($html)->toContain($class);
    }
    expect($html)->toContain('>Draft<')->toContain('>Cash<')->toContain('>Complete<');
    $draftPos = strpos($html, '@click="saveDraft()"');
    $buttonsHtml = substr($html, $draftPos, strpos($html, 'Enter do dafa') - $draftPos);
    expect($buttonsHtml)->not->toContain('<svg');
});
