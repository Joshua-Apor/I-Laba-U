<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function portalCustomer(string $name, string $phone): Customer
{
    return Customer::query()->create([
        'name' => $name,
        'contact_number' => $phone,
        'email' => strtolower(str_replace(' ', '', $name)).'@example.com',
        'password' => Customer::defaultPasswordFor($name),
    ]);
}

function portalOrder(int $customerId, string $status, float $total): int
{
    $employeeId = (int) User::factory()->create(['role' => 'employee'])->getKey();

    return (int) DB::table('laundry_orders')->insertGetId([
        'customer_id' => $customerId, 'user_id' => $employeeId, 'order_date' => '2026-12-17', 'order_time' => '10:00:00',
        'order_type' => 'Drop Off', 'total_amount' => $total, 'amount_paid' => 0, 'balance' => $total, 'order_status' => $status,
    ]);
}

it('builds the default password from the name without spaces plus 123', function () {
    expect(Customer::defaultPasswordFor('Maria Santos'))->toBe('MariaSantos123')
        ->and(Customer::defaultPasswordFor("  Juan  dela\tCruz "))->toBe('Juandela'.'Cruz123');
});

it('lets a customer sign in with the default password', function () {
    portalCustomer('Maria Santos', '09171234567');

    $this->post(route('customer.login.store'), ['identifier' => 'mariasantos@example.com', 'password' => 'MariaSantos123'])
        ->assertRedirect(route('customer.portal'));
});

it('treats a customer still on the default password as unclaimed when signing up', function () {
    $customer = portalCustomer('Maria Santos', '09171234567');

    $this->post(route('customer.signup.store'), [
        'name' => 'Maria Santos', 'contact_number' => '09171234567', 'email' => 'mariasantos@example.com',
        'password' => 'MyOwnPass99', 'password_confirmation' => 'MyOwnPass99',
    ])->assertRedirect(route('customer.login'));

    expect(Hash::check('MyOwnPass99', $customer->fresh()->password))->toBeTrue();
});

it('shows only the signed-in customer their own orders and statuses', function () {
    $maria = portalCustomer('Maria Santos', '09171234567');
    $other = portalCustomer('Juan Cruz', '09181234567');
    $mine = portalOrder($maria->customer_id, 'Processing', 325);
    $theirs = portalOrder($other->customer_id, 'Ready for Pickup', 999);

    $this->actingAs($maria, 'customer')->get(route('customer.portal'))
        ->assertOk()->assertSee('Hi, Maria!')->assertSee("Order #{$mine}")->assertDontSee("Order #{$theirs}");

    $this->actingAs($maria, 'customer')->get(route('customer.orders'))
        ->assertOk()->assertSee("Order #{$mine}")->assertSee('Processing')->assertDontSee("Order #{$theirs}");
});

it('requires a customer sign-in to view the order history', function () {
    $this->get(route('customer.orders'))->assertRedirect();
});
