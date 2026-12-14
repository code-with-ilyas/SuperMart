<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\TenantRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function ledgerIndexTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function ledgerIndexOwner(Tenant $tenant): User
{
    $branch = Branch::create([
        'tenant_id'  => $tenant->id,
        'name'       => 'Main Branch',
        'is_primary' => true,
    ]);

    return User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'name'              => 'Ledger Owner',
        'email'             => 'ledger-index-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function ledgerIndexCustomer(Tenant $tenant, string $name, string $phone = '0300-1112222'): Customer
{
    $customer = new Customer([
        'name'    => $name,
        'phone'   => $phone,
        'address' => 'Main Bazaar',
    ]);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    return $customer;
}

function ledgerIndexOrder(Customer $customer, User $user, float $total, float $paid, int $daysAgo = 0): Order
{
    $order = new Order([
        'customer_id'       => $customer->id,
        'user_id'           => $user->id,
        'total_amount'      => $total,
        'paid_amount'       => $paid,
        'remaining_balance' => $total - $paid,
        'payment_method'    => 'cash',
        'payment_type'      => $paid >= $total ? 'full' : 'partial',
        'status'            => 'completed',
        'order_date'        => now()->subDays($daysAgo),
    ]);
    $order->tenant_id = $customer->tenant_id;
    $order->save();

    return $order;
}

test('ledger page lists customers with correct baqaya totals', function () {
    $tenant = ledgerIndexTenant('Ledger Index Mart');
    $owner  = ledgerIndexOwner($tenant);

    $ahmad = ledgerIndexCustomer($tenant, 'Ahmad Raza', '0300-5551234');
    ledgerIndexOrder($ahmad, $owner, 1000, 400, 5); // due 600
    ledgerIndexOrder($ahmad, $owner, 500, 500, 1);  // due 0

    $bilal = ledgerIndexCustomer($tenant, 'Bilal Khan', '0321-9998887');
    ledgerIndexOrder($bilal, $owner, 2000, 2000, 2); // cleared

    $response = $this->actingAs($owner)->get(route('customer-ledger.index'));

    $response->assertOk();
    $response->assertSee('Customer Ledger');
    $response->assertSee('Ahmad Raza');
    $response->assertSee('Bilal Khan');
    // Ahmad: sales 1500, received 900, baqaya 600
    $response->assertSee('Rs 1,500.00');
    $response->assertSee('Rs 900.00');
    $response->assertSee('Rs 600.00');
    // Bilal is cleared
    $response->assertSee('Cleared');
    // View Ledger buttons link to the per-customer ledger
    $response->assertSee(route('customers.ledger', $ahmad), false);
    $response->assertSee('View Ledger');
});

test('ledger page does not show other tenants customers', function () {
    $tenant  = ledgerIndexTenant('Mine Mart');
    $owner   = ledgerIndexOwner($tenant);
    $mine    = ledgerIndexCustomer($tenant, 'My Customer');
    ledgerIndexOrder($mine, $owner, 800, 300, 1);

    $otherTenant = ledgerIndexTenant('Other Mart');
    $otherOwner  = ledgerIndexOwner($otherTenant);
    $theirs      = ledgerIndexCustomer($otherTenant, 'Other Tenant Customer');
    ledgerIndexOrder($theirs, $otherOwner, 5000, 0, 1);

    $response = $this->actingAs($owner)->get(route('customer-ledger.index'));

    $response->assertOk();
    $response->assertSee('My Customer');
    $response->assertDontSee('Other Tenant Customer');
    // Total baqaya card only counts this tenant (500, not 5500)
    $response->assertSee('Rs 500.00');
    $response->assertDontSee('Rs 5,500.00');
});

test('user without customers permission cannot open the ledger page', function () {
    $tenant = ledgerIndexTenant('Gate Ledger Mart');
    $owner  = ledgerIndexOwner($tenant);
    $branch = Branch::where('tenant_id', $tenant->id)->first();

    $posOnlyRole = TenantRole::create([
        'tenant_id'   => $tenant->id,
        'name'        => 'POS Only',
        'slug'        => 'pos-only',
        'permissions' => ['dashboard', 'pos'],
        'is_system'   => false,
    ]);

    $staff = User::create([
        'tenant_id'         => $tenant->id,
        'branch_id'         => $branch->id,
        'role_id'           => $posOnlyRole->id,
        'name'              => 'POS Staff',
        'email'             => 'pos-staff-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'cashier',
        'email_verified_at' => now(),
    ]);

    $this->actingAs($staff)->get(route('customer-ledger.index'))->assertForbidden();

    // Sidebar hides the Customer Ledger link for this user too
    $response = $this->actingAs($staff)->get(route('pos.index'));
    $response->assertOk();
    $response->assertDontSee('Customer Ledger');
});

test('ledger page has live search, filters and sidebar link', function () {
    $tenant = ledgerIndexTenant('Search Mart');
    $owner  = ledgerIndexOwner($tenant);
    $customer = ledgerIndexCustomer($tenant, 'Searchable Person', '0333-7776655');
    ledgerIndexOrder($customer, $owner, 1200, 200, 3);

    $response = $this->actingAs($owner)->get(route('customer-ledger.index'));

    $response->assertOk();
    // Live search input and filter chips
    $response->assertSee('id="ledger-search"', false);
    $response->assertSee('data-filter="all"', false);
    $response->assertSee('data-filter="baqaya"', false);
    $response->assertSee('data-filter="cleared"', false);
    // Search meta carries name + phone for instant filtering
    $response->assertSee('searchable person');
    $response->assertSee('0333-7776655');
    // Sidebar link to the dedicated page
    $response->assertSee(route('customer-ledger.index'), false);
    $response->assertSee('Customer Ledger');
});
