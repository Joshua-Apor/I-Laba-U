<?php

use App\Models\User;
use App\Services\OrderEstimateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function estimateOrder(int $customerId, int $userId, string $time, float $weight, string $status = 'Processing'): int
{
    return (int) DB::table('laundry_orders')->insertGetId([
        'customer_id' => $customerId,
        'user_id' => $userId,
        'order_date' => '2026-12-20',
        'order_time' => $time,
        'order_type' => 'Drop Off',
        'laundry_weight' => $weight,
        'estimated_minutes' => app(OrderEstimateService::class)->minutesForWeight($weight),
        'total_amount' => 175,
        'amount_paid' => 175,
        'balance' => 0,
        'order_status' => $status,
    ]);
}

it('estimates one hour for every started 10 kilos', function () {
    $service = new OrderEstimateService;

    expect($service->minutesForWeight(5))->toBe(60)
        ->and($service->minutesForWeight(10))->toBe(60)
        ->and($service->minutesForWeight(10.1))->toBe(120)
        ->and($service->minutesForWeight(20))->toBe(120)
        ->and($service->minutesForWeight(null))->toBeNull();
});

it('schedules processing orders on separate washers when capacity is available', function () {
    Carbon::setTestNow('2026-12-20 09:05:00');
    $user = User::factory()->create(['role' => 'employee']);
    $customerId = DB::table('customers')->insertGetId(['name' => 'A', 'contact_number' => '09123456789']);
    $first = estimateOrder($customerId, $user->getKey(), '09:00:00', 10);
    $second = estimateOrder($customerId, $user->getKey(), '09:00:00', 10);
    estimateOrder($customerId, $user->getKey(), '09:05:00', 5, 'Completed');

    $schedule = app(OrderEstimateService::class)->processingSchedule();

    expect($schedule[$first]['start']->format('H:i'))->toBe('09:05')
        ->and($schedule[$first]['end']->format('H:i'))->toBe('10:05')
        ->and($schedule[$second]['start']->format('H:i'))->toBe('09:05')
        ->and($schedule[$second]['end']->format('H:i'))->toBe('10:05');
});

it('moves a new load to the next opening when the washers are busy near closing', function () {
    Carbon::setTestNow('2026-12-20 17:30:00');
    $user = User::factory()->create(['role' => 'employee']);
    $customerId = DB::table('customers')->insertGetId(['name' => 'A', 'contact_number' => '09123456789']);

    foreach (range(1, 8) as $loadNumber) {
        estimateOrder($customerId, $user->getKey(), '09:00:00', 10);
    }

    $estimate = app(OrderEstimateService::class)->estimateDropOffAt(Carbon::parse('2026-12-20 17:30:00'));

    expect($estimate['available_machines'])->toBe(0)
        ->and($estimate['start']->format('Y-m-d H:i'))->toBe('2026-12-21 07:00')
        ->and($estimate['end']->format('Y-m-d H:i'))->toBe('2026-12-21 08:00');
});

it('queues loads beyond eight washers to the following opening', function () {
    Carbon::setTestNow('2026-12-20 17:30:00');
    $user = User::factory()->create(['role' => 'employee']);
    $customerId = DB::table('customers')->insertGetId(['name' => 'A', 'contact_number' => '09123456789']);

    foreach (range(1, 16) as $loadNumber) {
        estimateOrder($customerId, $user->getKey(), '09:00:00', 10);
    }

    $estimate = app(OrderEstimateService::class)->estimateDropOffAt(Carbon::parse('2026-12-21 07:00:00'));

    expect($estimate['available_machines'])->toBe(0)
        ->and($estimate['start']->format('Y-m-d H:i'))->toBe('2026-12-21 08:00')
        ->and($estimate['end']->format('Y-m-d H:i'))->toBe('2026-12-21 09:00');
});

it('shows estimates on the status page', function () {
    Carbon::setTestNow('2026-12-20 09:05:00');
    $user = User::factory()->create(['role' => 'employee']);
    $customerId = DB::table('customers')->insertGetId(['name' => 'A', 'contact_number' => '09123456789']);
    estimateOrder($customerId, $user->getKey(), '09:00:00', 10);

    $this->actingAs($user)->get(route('employee.orders.status'))->assertOk()->assertSee('Est. ready 10:05 AM');
    $this->actingAs($user)->get(route('orders.create'))->assertOk()->assertSee('data-order-estimate', false);
});
