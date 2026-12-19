
<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

it('allows an employee to open the customer import page', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $this->actingAs($employee)
        ->get(route('customers.import'))
        ->assertOk()
        ->assertSee('Import Customers')
        ->assertSee('CSV File Requirements');
});

it('allows a manager to open the customer import page', function () {
    $manager = User::factory()->create([
        'role' => 'manager',
    ]);

    $this->actingAs($manager)
        ->get(route('customers.import'))
        ->assertOk()
        ->assertSee('Import Customers');
});

it('imports valid customer records from a CSV file', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $csv = implode("\n", [
        'name,contact_number,email',
        'Juan Dela Cruz,09123456789,juan@example.com',
        'Maria Santos,09987654321,maria@example.com',
    ]);

    $response = $this->actingAs($employee)
        ->post(route('customers.import.store'), [
            'file' => UploadedFile::fake()->createWithContent(
                'customers.csv',
                $csv
            ),
        ]);

    $response->assertOk()
        ->assertViewHas('imported', 2)
        ->assertViewHas('skipped', 0);

    $this->assertDatabaseHas('customers', [
        'name' => 'Juan Dela Cruz',
        'contact_number' => '09123456789',
        'email' => 'juan@example.com',
    ]);

    $this->assertDatabaseHas('customers', [
        'name' => 'Maria Santos',
        'contact_number' => '09987654321',
        'email' => 'maria@example.com',
    ]);
});

it('skips invalid rows while importing valid customer records', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $csv = implode("\n", [
        'name,contact_number,email',
        'Juan Dela Cruz,09123456789,juan@example.com',
        'Invalid Customer,12345,invalid@example.com',
        'Maria Santos,09987654321,maria@example.com',
    ]);

    $response = $this->actingAs($employee)
        ->post(route('customers.import.store'), [
            'file' => UploadedFile::fake()->createWithContent(
                'customers.csv',
                $csv
            ),
        ]);

    $response->assertOk()
        ->assertViewHas('imported', 2)
        ->assertViewHas('skipped', 1)
        ->assertViewHas('rowErrors', function ($errors) {
            return count($errors) === 1
                && str_contains($errors[0], 'Row 3');
        });

    $this->assertDatabaseCount('customers', 2);
});

it('rejects duplicate contact numbers within the same CSV file', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $csv = implode("\n", [
        'name,contact_number,email',
        'Juan Dela Cruz,09123456789,juan@example.com',
        'Maria Santos,09123456789,maria@example.com',
    ]);

    $response = $this->actingAs($employee)
        ->post(route('customers.import.store'), [
            'file' => UploadedFile::fake()->createWithContent(
                'customers.csv',
                $csv
            ),
        ]);

    $response->assertOk()
        ->assertViewHas('imported', 1)
        ->assertViewHas('skipped', 1);

    $this->assertDatabaseCount('customers', 1);
});

it('rejects customer records that already exist in the database', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    Customer::query()->create([
        'name' => 'Existing Customer',
        'contact_number' => '09123456789',
        'email' => 'existing@example.com',
        'password' => null,
    ]);

    $csv = implode("\n", [
        'name,contact_number,email',
        'Existing Customer,09123456789,existing@example.com',
        'New Customer,09987654321,new@example.com',
    ]);

    $response = $this->actingAs($employee)
        ->post(route('customers.import.store'), [
            'file' => UploadedFile::fake()->createWithContent(
                'customers.csv',
                $csv
            ),
        ]);

    $response->assertOk()
        ->assertViewHas('imported', 1)
        ->assertViewHas('skipped', 1);

    $this->assertDatabaseCount('customers', 2);

    $this->assertDatabaseHas('customers', [
        'name' => 'New Customer',
        'contact_number' => '09987654321',
    ]);
});

it('allows customer records without an email address', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $csv = implode("\n", [
        'name,contact_number,email',
        'Juan Dela Cruz,09123456789,',
    ]);

    $response = $this->actingAs($employee)
        ->post(route('customers.import.store'), [
            'file' => UploadedFile::fake()->createWithContent(
                'customers.csv',
                $csv
            ),
        ]);

    $response->assertOk()
        ->assertViewHas('imported', 1)
        ->assertViewHas('skipped', 0);

    $this->assertDatabaseHas('customers', [
        'name' => 'Juan Dela Cruz',
        'contact_number' => '09123456789',
        'email' => null,
    ]);

    $imported = Customer::query()->where('contact_number', '09123456789')->firstOrFail();
    expect(Hash::check('JuanDelaCruz123', $imported->password))->toBeTrue();
});

it('rejects CSV files with incorrect column headers', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $csv = implode("\n", [
        'fullname,phone,email',
        'Juan Dela Cruz,09123456789,juan@example.com',
    ]);

    $this->actingAs($employee)
        ->from(route('customers.import'))
        ->post(route('customers.import.store'), [
            'file' => UploadedFile::fake()->createWithContent(
                'customers.csv',
                $csv
            ),
        ])
        ->assertRedirect(route('customers.import'))
        ->assertSessionHasErrors('file');

    $this->assertDatabaseCount('customers', 0);
});

it('provides a downloadable customer CSV template', function () {
    $employee = User::factory()->create([
        'role' => 'employee',
    ]);

    $this->actingAs($employee)
        ->get(route('customers.import.template'))
        ->assertDownload('customer-import-template.csv');
});

it('does not allow guests to access the customer import page', function () {
    $this->get(route('customers.import'))
        ->assertRedirect(route('login'));
});
