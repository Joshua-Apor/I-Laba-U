<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ServiceSeeder::class);

        if (app()->environment('production')) {
            $this->seedInitialManager();

            return;
        }

        if (! config('app.seed_demo_data')) {
            return;
        }

        User::query()->updateOrCreate([
            'username' => 'manager',
        ], [
            'name' => 'Demo Manager',
            'email' => 'ilabaulaundryshop@gmail.com',
            'password' => 'manager123',
            'role' => 'manager',
            'must_change_password' => true,
        ]);

        $employee = User::query()->updateOrCreate([
            'username' => 'employee',
        ], [
            'name' => 'Employee',
            'email' => 'demo.employee@example.com',
            'password' => 'employee123',
            'role' => 'employee',
            'must_change_password' => true,
        ]);

        $customerNames = [
            'Maria Santos', 'Joshua Dela Cruz', 'Angela Reyes', 'Mark Villanueva', 'Sofia Garcia',
            'Daniel Mendoza', 'Andrea Bautista', 'Miguel Flores', 'Camille Navarro', 'Gabriel Ramos',
            'Isabella Torres', 'Nathaniel Castillo', 'Bea Aquino', 'Rafael Gonzales', 'Trisha Lim',
            'Carlo Fernandez', 'Nicole Rivera',
        ];
        $customers = collect($customerNames)->map(function (string $name, int $index): Customer {
            $customerNumber = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);

            return Customer::query()->updateOrCreate(
                ['email' => "customer{$customerNumber}@example.com"],
                [
                    'name' => $name,
                    'contact_number' => '0912345'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'password' => '12345678',
                ],
            );
        });

        $demoPaymentOrderIds = DB::table('payments')
            ->where('reference_number', 'like', 'DEMO-%')
            ->pluck('order_id');
        $existingDemoOrderIds = DB::table('laundry_orders')
            ->where('user_id', $employee->getKey())
            ->whereIn('order_id', $demoPaymentOrderIds)
            ->orderBy('order_id')
            ->limit(30)
            ->pluck('order_id');
        $dropOffService = DB::table('product_and_service')
            ->where('available_for', 'Drop Off')
            ->where('is_primary_service', true)
            ->firstOrFail(['item_id', 'base_price']);

        foreach (range(0, 29) as $orderNumber) {
            $isCompleted = $orderNumber < 18;
            $isReadyForPickup = $orderNumber >= 18 && $orderNumber < 26;
            $daysBeforeToday = $isCompleted
                ? 7 + (($orderNumber % 18) * 4)
                : ($isReadyForPickup ? 7 - ($orderNumber - 18) : 0);
            $orderDate = now()->subDays($daysBeforeToday)->toDateString();
            $orderStatus = $isCompleted
                ? 'Completed'
                : ($isReadyForPickup ? 'Ready for Pickup' : 'Processing');
            $weight = fake()->randomFloat(2, 1, 10);
            $totalAmount = 175 + max((int) floor($weight) - 5, 0) * (float) $dropOffService->base_price;
            $amountPaid = $isCompleted ? $totalAmount : round($totalAmount / 2, 2);
            $balance = round($totalAmount - $amountPaid, 2);
            $customer = $customers->get($orderNumber % $customers->count());
            $readyForPickupAt = $orderStatus === 'Ready for Pickup'
                ? now()->subDays($daysBeforeToday)->startOfDay()
                : null;
            $orderAttributes = [
                'customer_id' => $customer->getKey(),
                'user_id' => $employee->getKey(),
                'employee_name' => $employee->name,
                'order_date' => $orderDate,
                'order_time' => '09:00:00',
                'laundry_weight' => $weight,
                'order_type' => 'Drop Off',
                'self_service_loads' => null,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'order_status' => $orderStatus,
                'pickup_date' => $isCompleted ? $orderDate : null,
                'ready_for_pickup_at' => $readyForPickupAt,
                'storage_fee' => 0,
            ];
            $existingDemoOrderId = $existingDemoOrderIds->get($orderNumber);

            if ($existingDemoOrderId !== null) {
                DB::table('laundry_orders')
                    ->where('order_id', $existingDemoOrderId)
                    ->update($orderAttributes);
                DB::table('order_services')
                    ->where('order_id', $existingDemoOrderId)
                    ->update([
                        'item_id' => $dropOffService->item_id,
                        'quantity' => 1,
                        'service_fee' => $totalAmount,
                    ]);
                DB::table('payments')
                    ->where('order_id', $existingDemoOrderId)
                    ->where('reference_number', 'DEMO-'.$existingDemoOrderId)
                    ->update([
                        'payment_date' => $orderDate,
                        'amount' => $amountPaid,
                        'payment_method' => 'Cash',
                        'payment_status' => $balance === 0.0 ? 'Paid' : 'Partial',
                    ]);

                continue;
            }

            Order::factory()->create($orderAttributes);
        }
    }

    private function seedInitialManager(): void
    {
        if (User::query()->exists()) {
            return;
        }

        /** @var array{name: mixed, username: mixed, email: mixed, password: mixed} $initialManager */
        $initialManager = config('app.initial_manager');
        $hasAnyInitialManagerValue = collect($initialManager)
            ->contains(fn (mixed $value): bool => is_string($value) && trim($value) !== '');

        if (! $hasAnyInitialManagerValue) {
            return;
        }

        foreach (['name', 'username', 'email', 'password'] as $key) {
            if (! is_string($initialManager[$key] ?? null) || trim($initialManager[$key]) === '') {
                throw new RuntimeException("INITIAL_MANAGER_{$key} must be set to create the first production manager.");
            }
        }

        if (filter_var($initialManager['email'], FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('INITIAL_MANAGER_EMAIL must be a valid email address.');
        }

        if (strlen($initialManager['password']) < 12) {
            throw new RuntimeException('INITIAL_MANAGER_PASSWORD must be at least 12 characters long.');
        }

        User::query()->create([
            'name' => trim($initialManager['name']),
            'username' => trim($initialManager['username']),
            'email' => trim($initialManager['email']),
            'password' => $initialManager['password'],
            'role' => 'manager',
            'must_change_password' => true,
        ]);
    }
}
