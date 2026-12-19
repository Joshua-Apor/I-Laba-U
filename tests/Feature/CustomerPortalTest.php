<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('builds the default password from the name without spaces plus 123', function () {
    expect(Customer::defaultPasswordFor('Maria Santos'))->toBe('MariaSantos123')
        ->and(Customer::defaultPasswordFor('  Juan  de la Cruz '))->toBe('JuandelaCruz123');
});

it('gives customers created from a new order the default password and lets them sign in', function () {
    Mail::fake();

    $employee = User::factory()->create(['role' => 'employee']);
    $serviceId = DB::table('product_and_service')->insertGetId([
        'item_name' => 'Drop Off',
        'item_type' => 'Service',
        'is_primary_service' => true,
        'available_for' => 'Drop Off',
        'description' => null,
        'base_price' => 35,
        'price_unit' => '/kg',
    ], 'item_id');

    $this->actingAs($employee)->post(route('orders.store'), [
        'full_name' => 'Maria Santos',
        'phone_number' => '09123456789',
        'email' => 'Maria@Example.com',
        'order_type' => 'Drop Off',
        'weight' => 5,
        'services' => [$serviceId],
        'payment_method' => 'Cash',
        'amount_paid' => '100',
    ])->assertRedirect(route('records.index'));

    $customer = Customer::query()->where('contact_number', '09123456789')->firstOrFail();
    expect(Hash::check('MariaSantos123', $customer->password))->toBeTrue()
        ->and($customer->email)->toBe('maria@example.com');

    auth()->logout();

    $this->post(route('customer.login.store'), ['identifier' => '09123456789', 'password' => 'MariaSantos123'])
        ->assertRedirect(route('customer.portal'));
    $this->assertAuthenticated('customer');
});

it('lets a customer sign in with their email address', function () {
    Customer::query()->create(['name' => 'Ana Reyes', 'contact_number' => '09111111111', 'email' => 'ana@example.com', 'password' => Customer::defaultPasswordFor('Ana Reyes')]);

    $this->post(route('customer.login.store'), ['identifier' => 'ANA@example.com', 'password' => 'AnaReyes123'])
        ->assertRedirect(route('customer.portal'));
});

it('only shows a customer their own orders in the portal', function () {
    $employee = User::factory()->create(['role' => 'employee']);
    $serviceId = DB::table('product_and_service')->insertGetId([
        'item_name' => 'Drop Off', 'item_type' => 'Service', 'is_primary_service' => true,
        'available_for' => 'Drop Off', 'description' => null, 'base_price' => 35, 'price_unit' => '/kg',
    ], 'item_id');

    $mine = Customer::query()->create(['name' => 'Ana Reyes', 'contact_number' => '09111111111', 'email' => 'ana@example.com', 'password' => 'secret123']);
    $other = Customer::query()->create(['name' => 'Other Person', 'contact_number' => '09222222222', 'email' => null, 'password' => 'secret123']);

    foreach ([[$mine, 'Processing', 111.0], [$other, 'Processing', 999.0]] as [$customer, $status, $total]) {
        $orderId = DB::table('laundry_orders')->insertGetId([
            'customer_id' => $customer->customer_id, 'user_id' => $employee->user_id, 'order_date' => '2026-12-18',
            'order_time' => '10:00:00', 'laundry_weight' => 5, 'order_type' => 'Drop Off', 'total_amount' => $total,
            'amount_paid' => 0, 'balance' => $total, 'order_status' => $status,
        ], 'order_id');
        DB::table('order_services')->insert(['order_id' => $orderId, 'item_id' => $serviceId, 'quantity' => 1, 'service_fee' => $total]);
    }

    $this->actingAs($mine, 'customer')->get(route('customer.orders'))
        ->assertOk()
        ->assertSee('₱111.00')
        ->assertDontSee('₱999.00');

    $this->actingAs($mine, 'customer')->get(route('customer.portal'))->assertOk()->assertSee('Hi, Ana!');
});

it('lets a customer update their profile details', function () {
    $customer = Customer::query()->create(['name' => 'Ana Reyes', 'contact_number' => '09111111111', 'email' => 'ana@example.com', 'password' => 'secret123']);
    Customer::query()->create(['name' => 'Other Person', 'contact_number' => '09222222222', 'email' => 'other@example.com', 'password' => 'secret123']);

    $this->actingAs($customer, 'customer')->get(route('customer.profile'))->assertOk()->assertSee('My profile');

    $this->actingAs($customer, 'customer')->patch(route('customer.profile.update'), [
        'name' => 'Ana R. Reyes', 'contact_number' => '0933-333-3333', 'email' => 'NEW@example.com',
    ])->assertRedirect(route('customer.profile'));

    $this->assertDatabaseHas('customers', ['customer_id' => $customer->customer_id, 'name' => 'Ana R. Reyes', 'contact_number' => '09333333333', 'email' => 'new@example.com']);

    $this->actingAs($customer, 'customer')->patch(route('customer.profile.update'), [
        'name' => 'Ana R. Reyes', 'contact_number' => '09222222222', 'email' => 'new@example.com',
    ])->assertSessionHasErrors('contact_number');
});

it('requires the current password to change a customer password', function () {
    $customer = Customer::query()->create(['name' => 'Ana Reyes', 'contact_number' => '09111111111', 'email' => null, 'password' => 'AnaReyes123']);

    $this->actingAs($customer, 'customer')->put(route('customer.profile.password'), [
        'current_password' => 'wrong', 'password' => 'brandnew123', 'password_confirmation' => 'brandnew123',
    ])->assertSessionHasErrors('current_password');

    $this->actingAs($customer, 'customer')->put(route('customer.profile.password'), [
        'current_password' => 'AnaReyes123', 'password' => 'brandnew123', 'password_confirmation' => 'brandnew123',
    ])->assertRedirect(route('customer.profile'));

    expect(Hash::check('brandnew123', $customer->fresh()->password))->toBeTrue();
});

it('warns customers who still use the default password', function () {
    $customer = Customer::query()->create(['name' => 'Ana Reyes', 'contact_number' => '09111111111', 'email' => null, 'password' => 'AnaReyes123']);

    $this->actingAs($customer, 'customer')->get(route('customer.profile'))->assertSee('still using the password the shop gave you');
});
