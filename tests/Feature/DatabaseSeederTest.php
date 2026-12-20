
<?php

use App\Models\Customer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('seeds services, demo manager, employee, customers and orders in development', function () {
    expect(app()->environment('production'))->toBeFalse()
        ->and(config('app.seed_demo_data'))->toBeTrue();

    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseHas('users', [
        'username' => 'manager',
        'role' => 'manager',
    ]);

    $this->assertDatabaseHas('users', [
        'username' => 'employee',
        'role' => 'employee',
    ]);

    $this->assertDatabaseCount('customers', 17);
    $this->assertDatabaseCount('laundry_orders', 30);
    $this->assertDatabaseCount('product_and_service', 6);

    $customer = Customer::query()->where('email', 'customer01@example.com')->firstOrFail();
    expect(Hash::check('12345678', $customer->password))->toBeTrue();
});

it('skips demo data in production even when explicitly enabled', function () {
    config(['app.seed_demo_data' => true]);
    $this->app['env'] = 'production';

    $this->app->make(DatabaseSeeder::class)->run();

    $this->assertDatabaseCount('product_and_service', 6);
    $this->assertDatabaseCount('users', 0);
    $this->assertDatabaseCount('customers', 0);
    $this->assertDatabaseCount('laundry_orders', 0);
});
