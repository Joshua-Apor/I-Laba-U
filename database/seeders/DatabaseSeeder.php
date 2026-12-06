<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(ServiceSeeder::class);

        if (app()->environment('production') || ! config('app.seed_demo_data')) {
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

        $customers = collect([
            ['name' => 'Demo Customer 1', 'contact_number' => '09000000001', 'email' => 'demo.customer1@example.com'],
            ['name' => 'Demo Customer 2', 'contact_number' => '09000000002', 'email' => 'demo.customer2@example.com'],
            ['name' => 'Demo Customer 3', 'contact_number' => '09000000003', 'email' => 'demo.customer3@example.com'],
            ['name' => 'Demo Customer 4', 'contact_number' => '09000000004', 'email' => 'demo.customer4@example.com'],
            ['name' => 'Demo Customer 5', 'contact_number' => '09000000005', 'email' => 'demo.customer5@example.com'],
        ])->map(function (array $customer): Customer {
            return Customer::query()->updateOrCreate(
                ['email' => $customer['email']],
                [
                    'name' => $customer['name'],
                    'contact_number' => $customer['contact_number'],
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
            ->limit(10)
            ->pluck('order_id');

        foreach (range(0, 9) as $orderNumber) {
            $isCompleted = $orderNumber < 7;
            $daysBeforeToday = $isCompleted ? 90 - ($orderNumber * 10) : 2 - ($orderNumber - 7);
            $orderDate = now()->subDays($daysBeforeToday)->toDateString();
            $orderStatus = $isCompleted
                ? 'Completed'
                : ($orderNumber === 7 ? 'Processing' : 'Ready for Pickup');
            $weight = fake()->randomFloat(2, 1, 12);
            $totalAmount = round(max($weight, 5) * 35, 2);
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
}
