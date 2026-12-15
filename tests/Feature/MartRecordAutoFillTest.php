<?php

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\MartRecord;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\SaleReturn;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Phase 5 — MartRecords auto-fill from system data (B6)
|--------------------------------------------------------------------------
*/

function mrTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function mrAdmin(Tenant $tenant): User
{
    $branch = Branch::create(['tenant_id' => $tenant->id, 'name' => 'Main Branch', 'is_primary' => true]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Mart Admin',
        'email'             => 'mr-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function mrProduct(Tenant $tenant): Product
{
    $category = new ProductCategory(['name' => 'Grocery', 'code' => 'GRC-' . uniqid(), 'status' => 'active']);
    $category->tenant_id = $tenant->id;
    $category->save();

    $unit = new ProductUnit(['name' => 'Piece', 'short' => 'pc', 'status' => 'active']);
    $unit->tenant_id = $tenant->id;
    $unit->save();

    $product = new Product([
        'name' => 'MR Milk 1L', 'sku' => 'SKU-' . uniqid(),
        'category_id' => $category->id, 'unit_id' => $unit->id,
        'price' => 500, 'selling_price' => 500, 'cost_price' => 300, 'status' => 1,
    ]);
    $product->tenant_id = $tenant->id;
    $product->save();

    return $product;
}

function mrOrder(Tenant $tenant, User $user, float $total, Carbon $at, float $discount = 0): Order
{
    $order = new Order([
        'user_id' => $user->id,
        'total_amount' => $total,
        'paid_amount' => $total,
        'remaining_balance' => 0,
        'payment_type' => 'cash',
        'discount' => $discount,
        'status' => 'completed',
    ]);
    $order->tenant_id = $tenant->id;
    $order->created_at = $at;
    $order->updated_at = $at;
    $order->save();

    return $order;
}

test('mart record amounts come from system totals for the month', function () {
    $tenant = mrTenant('Mart Auto');
    $admin  = mrAdmin($tenant);
    $product = mrProduct($tenant);

    $month = Carbon::create(2026, 11, 1);

    // Sales: 1000 (full) + 900 (1000 with 10% discount = 900 total)
    mrOrder($tenant, $admin, 1000, $month->copy()->addDays(3));
    mrOrder($tenant, $admin, 900, $month->copy()->addDays(5), 100);

    // Sale return of 450 in the same month
    $return = new SaleReturn([
        'product_id' => $product->id, 'quantity' => 1, 'price' => 450,
        'total_amount' => 450, 'return_date' => $month->copy()->addDays(7)->toDateString(),
        'status' => 'completed',
    ]);
    $return->tenant_id = $tenant->id;
    $return->save();

    // Expense 300 in the month
    $category = new ExpenseCategory(['name' => 'Rent', 'status' => true]);
    $category->tenant_id = $tenant->id;
    $category->save();

    $expense = new Expense([
        'expense_category_id' => $category->id, 'amount' => 300,
        'expense_date' => $month->copy()->addDays(2)->toDateString(),
        'user_id' => $admin->id, 'status' => true,
    ]);
    $expense->tenant_id = $tenant->id;
    $expense->save();

    // A sale in a different month must not leak in
    mrOrder($tenant, $admin, 5000, $month->copy()->addMonth());

    $this->actingAs($admin)
        ->post(route('mart-records.store'), ['year' => 2026, 'month' => 11, 'notes' => 'November hisaab'])
        ->assertRedirect(route('mart-records.index'));

    $record = MartRecord::where('tenant_id', $tenant->id)->first();

    expect($record)->not->toBeNull()
        ->and((float) $record->total_sale)->toBe(1450.0)      // 1900 − 450
        ->and((float) $record->total_expense)->toBe(300.0)
        ->and((float) $record->net_cash)->toBe(1150.0)
        ->and($record->source)->toBe('auto')
        ->and($record->notes)->toBe('November hisaab');
});

test('mart record preview returns system totals as json', function () {
    $tenant = mrTenant('Mart Preview');
    $admin  = mrAdmin($tenant);

    mrOrder($tenant, $admin, 2000, Carbon::create(2026, 10, 10));

    $this->actingAs($admin)
        ->getJson(route('mart-records.preview', ['year' => 2026, 'month' => 10]))
        ->assertOk()
        ->assertJsonPath('total_sale', 2000)
        ->assertJsonPath('total_expense', 0)
        ->assertJsonPath('net_cash', 2000)
        ->assertJsonPath('exists', false);
});

test('mart record does not include another tenant data', function () {
    $tenantA = mrTenant('Mart A');
    $tenantB = mrTenant('Mart B');
    $adminA  = mrAdmin($tenantA);
    $adminB  = mrAdmin($tenantB);

    mrOrder($tenantA, $adminA, 1000, Carbon::create(2026, 9, 5));
    mrOrder($tenantB, $adminB, 9999, Carbon::create(2026, 9, 5));

    $this->actingAs($adminA)
        ->post(route('mart-records.store'), ['year' => 2026, 'month' => 9])
        ->assertRedirect(route('mart-records.index'));

    $record = MartRecord::where('tenant_id', $tenantA->id)->first();
    expect((float) $record->total_sale)->toBe(1000.0);
});

test('duplicate month is rejected and edit refreshes from system', function () {
    $tenant = mrTenant('Mart Dup');
    $admin  = mrAdmin($tenant);

    mrOrder($tenant, $admin, 1000, Carbon::create(2026, 8, 3));

    $this->actingAs($admin)->post(route('mart-records.store'), ['year' => 2026, 'month' => 8]);

    $this->actingAs($admin)
        ->post(route('mart-records.store'), ['year' => 2026, 'month' => 8])
        ->assertSessionHasErrors('month');

    expect(MartRecord::where('tenant_id', $tenant->id)->count())->toBe(1);

    // A later sale in the same month; editing refreshes the amounts.
    mrOrder($tenant, $admin, 500, Carbon::create(2026, 8, 20));

    $record = MartRecord::where('tenant_id', $tenant->id)->first();

    $this->actingAs($admin)
        ->put(route('mart-records.update', $record), ['year' => 2026, 'month' => 8, 'notes' => 'refreshed'])
        ->assertRedirect(route('mart-records.index'));

    expect((float) $record->fresh()->total_sale)->toBe(1500.0)
        ->and($record->fresh()->source)->toBe('auto');
});

test('old manual record keeps its values until edited', function () {
    $tenant = mrTenant('Mart Legacy');
    $admin  = mrAdmin($tenant);

    $legacy = new MartRecord([
        'year' => 2025, 'month' => 5,
        'total_sale' => 7777, 'total_expense' => 1111, 'notes' => 'purana manual',
    ]);
    $legacy->tenant_id = $tenant->id;
    $legacy->save();

    $this->actingAs($admin)
        ->get(route('mart-records.index'))
        ->assertOk()
        ->assertSee('MANUAL');

    expect((float) $legacy->fresh()->total_sale)->toBe(7777.0)
        ->and($legacy->fresh()->source)->toBeNull();
});
