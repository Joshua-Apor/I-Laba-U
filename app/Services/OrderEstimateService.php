<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderEstimateService
{
    /** Each started washer load takes one hour. */
    public const MINUTES_PER_BATCH = 60;

    public const KILOS_PER_BATCH = 10;

    public const WASHING_MACHINE_COUNT = 8;

    public function minutesForWeight(?float $weight): ?int
    {
        if ($weight === null || $weight <= 0) {
            return null;
        }

        return (int) ceil($weight / self::KILOS_PER_BATCH) * self::MINUTES_PER_BATCH;
    }

    public function minutesForLoads(?int $loads): ?int
    {
        if ($loads === null || $loads <= 0) {
            return null;
        }

        return (int) ceil($loads / self::WASHING_MACHINE_COUNT) * self::MINUTES_PER_BATCH;
    }

    /**
     * @return Collection<int, array{start: Carbon, end: Carbon, minutes: int}> keyed by order id
     */
    public function processingSchedule(): Collection
    {
        return $this->machineSchedule()['orders'];
    }

    /**
     * Estimates when a drop-off load can start and finish using current washer demand.
     *
     * @return array{start: Carbon, end: Carbon, minutes: int, available_machines: int}
     */
    public function estimateDropOffAt(Carbon $dropOffAt): array
    {
        ['machines' => $machines] = $this->machineSchedule();
        $availableMachines = count(array_filter($machines, fn (Carbon $availableAt): bool => $availableAt->lessThanOrEqualTo($dropOffAt)));
        $start = null;

        foreach ($machines as $availableAt) {
            $machineStart = $availableAt->gt($dropOffAt) ? $availableAt->copy() : $dropOffAt->copy();
            $machineStart = $this->fitLoadIntoOperatingHours(
                $machineStart,
                now()->copy()->startOfDay()->setTime(19, 0),
            );

            if ($start === null || $machineStart->lt($start)) {
                $start = $machineStart;
            }
        }

        $end = $start->copy()->addMinutes(self::MINUTES_PER_BATCH);

        return [
            'start' => $start,
            'end' => $end,
            'minutes' => self::MINUTES_PER_BATCH,
            'available_machines' => $availableMachines,
        ];
    }

    /** When the current queue finishes, or null when nothing is being processed. */
    public function queueEndsAt(): ?Carbon
    {
        $ends = $this->processingSchedule()->pluck('end');

        return $ends->isEmpty() ? null : $ends->max();
    }

    /**
     * Sets `estimatedStart`, `estimatedEnd` and `estimatedMinutes` on Processing orders.
     *
     * @param  iterable<Order>  $orders
     */
    public function attach(iterable $orders): void
    {
        $schedule = $this->processingSchedule();

        foreach ($orders as $order) {
            $slot = $order->status === 'Processing' ? $schedule->get((int) $order->order_id) : null;

            $order->setAttribute('estimatedStart', $slot['start'] ?? null);
            $order->setAttribute('estimatedEnd', $slot['end'] ?? null);
        }
    }

    public static function formatMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        return trim(($hours > 0 ? "{$hours} hr " : '').($remainder > 0 || $hours === 0 ? "{$remainder} min" : ''));
    }

    /**
     * @return array{orders: Collection<int, array{start: Carbon, end: Carbon, minutes: int}>, machines: array<int, Carbon>}
     */
    private function machineSchedule(): array
    {
        $currentTime = now();
        $openingTime = $currentTime->copy()->startOfDay()->setTime(7, 0);
        $closingTime = $currentTime->copy()->startOfDay()->setTime(19, 0);
        $now = $currentTime->lt($openingTime) ? $openingTime : $currentTime;
        $machines = array_fill(0, self::WASHING_MACHINE_COUNT, $now->copy());
        $orders = collect();

        $rows = DB::table('laundry_orders')
            ->where('order_status', 'Processing')
            ->orderBy('order_date')
            ->orderBy('order_time')
            ->orderBy('order_id')
            ->get(['order_id', 'order_date', 'order_time', 'order_type', 'laundry_weight', 'self_service_loads', 'estimated_minutes']);

        foreach ($rows as $row) {
            $placedAt = Carbon::parse($row->order_date.' '.($row->order_time ?? '00:00:00'));
            $loadCount = match ($row->order_type) {
                'Drop Off' => max(1, (int) ceil((float) ($row->laundry_weight ?? 0) / self::KILOS_PER_BATCH)),
                'Self Service' => max(1, (int) ($row->self_service_loads ?? 1)),
                default => max(1, (int) ceil((int) ($row->estimated_minutes ?? self::MINUTES_PER_BATCH) / self::MINUTES_PER_BATCH)),
            };
            $orderStart = null;
            $orderEnd = null;

            for ($loadIndex = 0; $loadIndex < $loadCount; $loadIndex++) {
                $machineIndex = array_key_first($machines);

                foreach ($machines as $index => $availableAt) {
                    if ($availableAt->lt($machines[$machineIndex])) {
                        $machineIndex = $index;
                    }
                }

                $start = $machines[$machineIndex]->gt($placedAt)
                    ? $machines[$machineIndex]->copy()
                    : $placedAt->copy();
                $start = $start->gt($now) ? $start : $now->copy();
                $start = $this->fitLoadIntoOperatingHours($start, $closingTime);
                $end = $start->copy()->addMinutes(self::MINUTES_PER_BATCH);
                $machines[$machineIndex] = $end;
                $orderStart = $orderStart === null || $start->lt($orderStart) ? $start : $orderStart;
                $orderEnd = $orderEnd === null || $end->gt($orderEnd) ? $end : $orderEnd;
            }

            $orders->put((int) $row->order_id, [
                'start' => $orderStart,
                'end' => $orderEnd,
                'minutes' => (int) $orderStart->diffInMinutes($orderEnd),
            ]);
        }

        return ['orders' => $orders, 'machines' => $machines];
    }

    private function fitLoadIntoOperatingHours(Carbon $start, Carbon $closingTime): Carbon
    {
        $openingTime = $start->copy()->startOfDay()->setTime(7, 0);
        $lastStartTime = $closingTime->copy()->setDate($start->year, $start->month, $start->day)->subMinutes(self::MINUTES_PER_BATCH);

        if ($start->lt($openingTime)) {
            return $openingTime;
        }

        if ($start->gt($lastStartTime)) {
            return $start->copy()->addDay()->startOfDay()->setTime(7, 0);
        }

        return $start;
    }
}
