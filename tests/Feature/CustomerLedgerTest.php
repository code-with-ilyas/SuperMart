<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

function ledgerTenant(string $name): Tenant
{
    return Tenant::create([
        'name'      => $name,
        'slug'      => Str::slug($name) . '-' . uniqid(),
        'is_active' => true,
    ]);
}

function ledgerOwner(Tenant $tenant): User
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
        'email'             => 'ledger-' . uniqid() . '@example.com',
        'password'          => Hash::make('secret123'),
        'role'              => 'admin',
        'email_verified_at' => now(),
    ]);
}

function ledgerCustomer(Tenant $tenant, string $name = 'Ahmad Raza'): Customer
{
    $customer = new Customer([
        'name'    => $name,
        'phone'   => '0300-5551234',
        'address' => 'Main Bazaar',
    ]);
    $customer->tenant_id = $tenant->id;
    $customer->save();

    return $customer;
}

function ledgerOrder(Customer $customer, User $user, float $total, float $paid, int $daysAgo = 0): Order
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

test('ledger shows correct baqaya from orders', function () {
    $tenant   = ledgerTenant('Ledger Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant);

    ledgerOrder($customer, $owner, 1000, 400, 5); // due 600
    ledgerOrder($customer, $owner, 500, 500, 1);  // due 0

    $response = $this->actingAs($owner)->get(route('customers.ledger', $customer));

    $response->assertOk();
    $response->assertSee('Ahmad Raza');
    $response->assertSee('Rs 600.00');   // baqaya
    $response->assertSee('Rs 1,500.00'); // total sales
    $response->assertSee('Rs 900.00');   // total received
});

test('receiving a payment allocates FIFO across oldest orders first', function () {
    $tenant   = ledgerTenant('FIFO Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant);

    $older = ledgerOrder($customer, $owner, 500, 200, 10); // due 300
    $newer = ledgerOrder($customer, $owner, 400, 200, 2);  // due 200

    $response = $this->actingAs($owner)->post(route('customers.payments.store', $customer), [
        'amount'         => 400,
        'payment_method' => 'cash',
    ]);

    $response->assertRedirect(route('customers.ledger', $customer));
    $response->assertSessionHas('success');

    expect((float) $older->fresh()->remaining_balance)->toBe(0.0);
    expect((float) $older->fresh()->paid_amount)->toBe(500.0);
    expect((float) $newer->fresh()->remaining_balance)->toBe(100.0);
    expect((float) $newer->fresh()->paid_amount)->toBe(300.0);

    $payment = CustomerPayment::where('customer_id', $customer->id)->first();
    expect($payment)->not->toBeNull();
    expect((float) $payment->amount)->toBe(400.0);
    expect($payment->allocations)->toHaveCount(2);
    expect($payment->order_id)->toBeNull(); // split across two orders

    expect($customer->fresh()->baqayaBalance())->toBe(100.0);
});

test('single order payment records order id on the payment', function () {
    $tenant   = ledgerTenant('Single Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant);

    $order = ledgerOrder($customer, $owner, 800, 300, 3); // due 500

    $this->actingAs($owner)->post(route('customers.payments.store', $customer), [
        'amount'         => 500,
        'payment_method' => 'bank',
        'reference'      => 'SLIP-99',
    ])->assertRedirect(route('customers.ledger', $customer));

    $payment = CustomerPayment::where('customer_id', $customer->id)->first();
    expect($payment->order_id)->toBe($order->id);
    expect((float) $order->fresh()->remaining_balance)->toBe(0.0);
});

test('overpayment beyond baqaya is rejected', function () {
    $tenant   = ledgerTenant('Overpay Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant);

    $order = ledgerOrder($customer, $owner, 300, 100, 2); // due 200

    $response = $this->actingAs($owner)->post(route('customers.payments.store', $customer), [
        'amount'         => 250,
        'payment_method' => 'cash',
    ]);

    $response->assertSessionHasErrors('amount');
    expect((float) $order->fresh()->remaining_balance)->toBe(200.0);
    expect(CustomerPayment::where('customer_id', $customer->id)->exists())->toBeFalse();
});

test('payment is rejected when customer has no baqaya', function () {
    $tenant   = ledgerTenant('Clear Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant);

    ledgerOrder($customer, $owner, 300, 300, 2); // fully paid

    $response = $this->actingAs($owner)->post(route('customers.payments.store', $customer), [
        'amount'         => 50,
        'payment_method' => 'cash',
    ]);

    $response->assertSessionHasErrors('amount');
});

test('cross tenant ledger access is blocked', function () {
    $tenantA   = ledgerTenant('Owner A Mart');
    $ownerA    = ledgerOwner($tenantA);
    $customerA = ledgerCustomer($tenantA, 'Private Customer');
    ledgerOrder($customerA, $ownerA, 100, 0, 1);

    $tenantB = ledgerTenant('Owner B Mart');
    $ownerB  = ledgerOwner($tenantB);

    $this->actingAs($ownerB)->get(route('customers.ledger', $customerA))->assertNotFound();
    $this->actingAs($ownerB)->get(route('customers.ledger.print', $customerA))->assertNotFound();
    $this->actingAs($ownerB)->post(route('customers.payments.store', $customerA), [
        'amount'         => 50,
        'payment_method' => 'cash',
    ])->assertNotFound();
});

test('ledger print renders the tenant brand name only', function () {
    $tenant   = ledgerTenant('Print Brand Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant);

    SiteSetting::setForTenant($tenant->id, [
        'brand_name'      => 'Print Brand Mart',
        'support_address' => '9 Canal Road',
        'support_phone'   => '0300-9998887',
    ]);

    ledgerOrder($customer, $owner, 200, 50, 1);

    $response = $this->actingAs($owner)->get(route('customers.ledger.print', $customer));

    $response->assertOk();
    $response->assertSee('Print Brand Mart');
    $response->assertSee('9 Canal Road');
    $response->assertSee('CUSTOMER LEDGER');
    $response->assertDontSee('SuperMart Demo');
});

test('customers index shows baqaya column and ledger button', function () {
    $tenant   = ledgerTenant('Index Mart');
    $owner    = ledgerOwner($tenant);
    $customer = ledgerCustomer($tenant, 'Baqaya Wala');

    ledgerOrder($customer, $owner, 750, 250, 1); // due 500

    $response = $this->actingAs($owner)->get(route('customers.index'));

    $response->assertOk();
    $response->assertSee('Baqaya');
    $response->assertSee('Rs 500.00');
    $response->assertSee(route('customers.ledger', $customer->id));
});
