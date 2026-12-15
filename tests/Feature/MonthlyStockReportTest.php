<?php

use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\Stock;
use App\Models\StockReport;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function srTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function srProductWithLastMonthSale(Tenant $tenant): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name'          => 'Monthly Rice 5kg',
        'sku'           => 'SKU-' . uniqid(),
        'category_id'   => $category->id,
        'unit_id'       => $unit->id,
        'price'         => 1000,
        'selling_price' => 1000,
        'cost_price'    => 700,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    $stock = new Stock(['product_id' => $product->id, 'current_stock' => 40, 'quantity' => 40, 'stock_type' => 'in']);
    $stock->tenant_id = $tenant->id;
    $stock->save();

    $soldAt = now()->subMonthNoOverflow()->startOfMonth()->addDays(4);

    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);
    $seller = User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Seller',
        'email'             => 'seller-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);

    $order = (new Order())->forceFill([
        'tenant_id'         => $tenant->id,
        'user_id'           => $seller->id,
        'total_amount'      => 5000,
        'paid_amount'       => 5000,
        'remaining_balance' => 0,
        'payment_type'      => 'cash',
        'payment_method'    => 'cash',
        'status'            => 'completed',
        'order_date'        => $soldAt,
        'created_at'        => $soldAt,
        'updated_at'        => $soldAt,
    ]);
    $order->save();

    (new OrderItem())->forceFill([
        'tenant_id'  => $tenant->id,
        'order_id'   => $order->id,
        'product_id' => $product->id,
        'quantity'   => 5,
        'price'      => 1000,
        'total'      => 5000,
        'created_at' => $soldAt,
        'updated_at' => $soldAt,
    ])->save();

    return $product;
}

test('monthly command generates the previous month report for an active tenant', function () {
    $tenant = srTenant('Auto Report Mart');
    $product = srProductWithLastMonthSale($tenant);

    $this->artisan('stock-reports:generate-monthly')->assertExitCode(0);

    $prev = now()->subMonthNoOverflow();
    $report = StockReport::withoutGlobalScope('tenant')
        ->where('tenant_id', $tenant->id)
        ->whereYear('from_date', $prev->year)
        ->whereMonth('from_date', $prev->month)
        ->first();

    expect($report)->not->toBeNull()
        ->and($report->created_by)->toBeNull()
        ->and($report->notes)->toContain('Auto-generated')
        ->and($report->items()->count())->toBe(1);

    $item = $report->items()->first();
    expect($item->product_id)->toBe($product->id)
        ->and((float) $item->stock_out)->toBe(5.0)
        ->and((float) $item->closing_stock)->toBe(40.0)
        ->and((float) $item->opening_stock)->toBe(45.0);
});

test('monthly command is idempotent and --force regenerates', function () {
    $tenant = srTenant('Idempotent Mart');
    srProductWithLastMonthSale($tenant);

    $this->artisan('stock-reports:generate-monthly')->assertExitCode(0);
    $this->artisan('stock-reports:generate-monthly')->assertExitCode(0);

    expect(StockReport::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count())->toBe(1);

    $this->artisan('stock-reports:generate-monthly', ['--force' => true])->assertExitCode(0);

    expect(StockReport::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count())->toBe(1);
});

test('monthly command accepts a specific month and skips tenants without data', function () {
    $tenant = srTenant('Specific Month Mart');
    srProductWithLastMonthSale($tenant);

    $emptyTenant = srTenant('Empty Mart');

    $prev = now()->subMonthNoOverflow();
    $this->artisan('stock-reports:generate-monthly', ['--month' => $prev->format('Y-m')])->assertExitCode(0);

    expect(StockReport::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->count())->toBe(1)
        ->and(StockReport::withoutGlobalScope('tenant')->where('tenant_id', $emptyTenant->id)->count())->toBe(0);
});

test('monthly stock report generation is scheduled', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('stock-reports:generate-monthly')
        ->assertExitCode(0);
});

test('manual stock report generation still works through the shared generator', function () {
    $tenant = srTenant('Manual Mart');
    srProductWithLastMonthSale($tenant);

    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);
    $admin = User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Report Admin',
        'email'             => 'sr-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);

    $prev = now()->subMonthNoOverflow();

    $this->actingAs($admin)
        ->post(route('stock-reports.store'), ['month' => $prev->month, 'year' => $prev->year])
        ->assertRedirect();

    $report = StockReport::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->first();
    expect($report)->not->toBeNull()
        ->and($report->created_by)->toBe($admin->id)
        ->and($report->items()->count())->toBe(1);
});

test('stock reports index loads and shows the auto-generated monthly report', function () {
    $tenant = srTenant('Index Mart');
    srProductWithLastMonthSale($tenant);

    $this->artisan('stock-reports:generate-monthly')->assertExitCode(0);

    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);
    $admin = User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Index Admin',
        'email'             => 'sr-index-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);

    $prev = now()->subMonthNoOverflow();

    $this->actingAs($admin)
        ->get(route('stock-reports.index'))
        ->assertOk()
        ->assertSee($prev->format('F Y') . ' Stock Report')
        ->assertSee('Auto-generated monthly report');
});
