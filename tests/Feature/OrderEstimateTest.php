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

it('estimates 40 minutes for every started 15 kilos', function () {
    $service = new OrderEstimateService;

    expect($service->minutesForWeight(5))->toBe(40)
        ->and($service->minutesForWeight(15))->toBe(40)
        ->and($service->minutesForWeight(15.1))->toBe(80)
        ->and($service->minutesForWeight(30))->toBe(80)
        ->and($service->minutesForWeight(null))->toBeNull();
});

it('chains processing orders one after another', function () {
    $user = User::factory()->create(['role' => 'employee']);
    $customerId = DB::table('customers')->insertGetId(['name' => 'A', 'contact_number' => '09123456789']);
    $first = estimateOrder($customerId, $user->getKey(), '09:00:00', 10);
    $second = estimateOrder($customerId, $user->getKey(), '09:10:00', 20);
    $third = estimateOrder($customerId, $user->getKey(), '11:00:00', 5);
    estimateOrder($customerId, $user->getKey(), '09:05:00', 5, 'Completed');

    $schedule = app(OrderEstimateService::class)->processingSchedule();

    expect($schedule[$first]['end']->format('H:i'))->toBe('09:40')
        ->and($schedule[$second]['start']->format('H:i'))->toBe('09:40')
        ->and($schedule[$second]['end']->format('H:i'))->toBe('11:00')
        ->and($schedule[$third]['start']->format('H:i'))->toBe('11:00')
        ->and($schedule[$third]['end']->format('H:i'))->toBe('11:40');
});

it('shows estimates on the status page', function () {
    Carbon::setTestNow('2026-12-20 09:05:00');
    $user = User::factory()->create(['role' => 'employee']);
    $customerId = DB::table('customers')->insertGetId(['name' => 'A', 'contact_number' => '09123456789']);
    estimateOrder($customerId, $user->getKey(), '09:00:00', 10);

    $this->actingAs($user)->get(route('employee.orders.status'))->assertOk()->assertSee('Est. ready 9:40 AM');
    $this->actingAs($user)->get(route('orders.create'))->assertOk()->assertSee('data-order-estimate', false);
});
