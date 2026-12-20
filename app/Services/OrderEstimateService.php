<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderEstimateService
{
    /** Minutes needed for every started batch of {@see self::KILOS_PER_BATCH} kilos. */
    public const MINUTES_PER_BATCH = 40;

    public const KILOS_PER_BATCH = 15;

    public function minutesForWeight(?float $weight): ?int
    {
        if ($weight === null || $weight <= 0) {
            return null;
        }

        return (int) ceil($weight / self::KILOS_PER_BATCH) * self::MINUTES_PER_BATCH;
    }

    /**
     * Processing orders run one after another, oldest first. Each order starts when the
     * previous one finishes (or when it was placed, if the queue was already empty).
     *
     * @return Collection<int, array{start: Carbon, end: Carbon, minutes: int}> keyed by order id
     */
    public function processingSchedule(): Collection
    {
        $cursor = null;

        return DB::table('laundry_orders')
            ->where('order_status', 'Processing')
            ->whereNotNull('estimated_minutes')
            ->orderBy('order_date')
            ->orderBy('order_time')
            ->orderBy('order_id')
            ->get(['order_id', 'order_date', 'order_time', 'estimated_minutes'])
            ->mapWithKeys(function (object $row) use (&$cursor): array {
                $placedAt = Carbon::parse($row->order_date.' '.($row->order_time ?? '00:00:00'));
                $start = $cursor !== null && $cursor->gt($placedAt) ? $cursor->copy() : $placedAt;
                $end = $start->copy()->addMinutes((int) $row->estimated_minutes);
                $cursor = $end;

                return [(int) $row->order_id => [
                    'start' => $start,
                    'end' => $end,
                    'minutes' => (int) $row->estimated_minutes,
                ]];
            });
    }

    /** When the current queue finishes, or null when nothing is being processed. */
    public function queueEndsAt(): ?Carbon
    {
        return $this->processingSchedule()->last()['end'] ?? null;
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
}
