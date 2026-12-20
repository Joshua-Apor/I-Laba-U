<?php

namespace App\Http\Controllers;

use App\Services\OrderEstimateService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerAvailabilityController extends Controller
{
    public function index(Request $request, OrderEstimateService $estimates): View
    {
        $now = now();
        $openingAt = $now->copy()->startOfDay()->setTime(7, 0);
        $closingAt = $now->copy()->startOfDay()->setTime(19, 0);
        $lastDropOffAt = $closingAt->copy()->subHour();
        $availability = null;
        $today = $now->toDateString();
        $defaultVisitDate = $now->format('H:i') <= $lastDropOffAt->format('H:i')
            ? $today
            : $now->copy()->addDay()->toDateString();
        $visitDate = $request->query('date', $defaultVisitDate);
        $defaultDropOffTime = $visitDate === $today
            ? $this->defaultDropOffTime($now, $openingAt, $lastDropOffAt)
            : '07:00';
        $dropOffTime = $request->query('dropoff_time', $defaultDropOffTime);
        $pickupTime = $request->query('pickup_time', Carbon::parse($visitDate.' '.$defaultDropOffTime)->addHour()->format('H:i'));
        $weight = $request->query('weight');

        if ($request->hasAny(['date', 'dropoff_time', 'pickup_time', 'weight'])) {
            $validated = $request->validate([
                'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'dropoff_time' => ['required', 'date_format:H:i'],
                'pickup_time' => ['required', 'date_format:H:i'],
                'weight' => ['required', 'numeric', 'min:0.1', 'max:10'],
            ], [
                'weight.max' => 'Drop-off laundry is limited to 10 kg.',
            ]);

            $visitDate = $validated['date'];
            $visitDay = Carbon::parse($visitDate);
            $openingAt = $visitDay->copy()->setTime(7, 0);
            $closingAt = $visitDay->copy()->setTime(19, 0);
            $lastDropOffAt = $closingAt->copy()->subHour();
            $dropOffAt = $visitDay->copy()->setTimeFromTimeString($validated['dropoff_time']);
            $pickupAt = $visitDay->copy()->setTimeFromTimeString($validated['pickup_time']);
            $isToday = $visitDate === $today;

            if ($dropOffAt->lt($openingAt) || $dropOffAt->gt($lastDropOffAt)) {
                throw ValidationException::withMessages([
                    'dropoff_time' => 'Choose a drop-off time between 7:00 AM and 6:00 PM.',
                ]);
            }

            if ($isToday && $dropOffAt->lt($now->copy()->startOfMinute())) {
                throw ValidationException::withMessages([
                    'dropoff_time' => 'Choose a time that has not passed yet today.',
                ]);
            }

            if ($pickupAt->lte($dropOffAt) || $pickupAt->gt($closingAt)) {
                throw ValidationException::withMessages([
                    'pickup_time' => 'Choose a pickup time after drop-off and no later than 7:00 PM.',
                ]);
            }

            $estimate = $estimates->estimateDropOffAt($dropOffAt, (float) $validated['weight']);
            $canMeetPickupTime = $estimate['end']->lte($pickupAt);

            $availability = [
                ...$estimate,
                'can_meet_pickup_time' => $canMeetPickupTime,
                'status' => ! $canMeetPickupTime
                    ? 'unlikely'
                    : (! $isToday
                        ? 'future'
                        : ($estimate['available_machines'] === 0 ? 'busy' : 'on_track')),
            ];
            $dropOffTime = $validated['dropoff_time'];
            $pickupTime = $validated['pickup_time'];
            $weight = $validated['weight'];
        }

        return view('customer.availability', [
            'customer' => $request->user('customer'),
            'availability' => $availability,
            'date' => $visitDate,
            'dropOffTime' => $dropOffTime,
            'pickupTime' => $pickupTime,
            'weight' => $weight,
            'lastDropOffTime' => $lastDropOffAt->format('H:i'),
            'canCheckDate' => $visitDate !== $today || $now->format('H:i') <= $lastDropOffAt->format('H:i'),
        ]);
    }

    private function defaultDropOffTime(Carbon $now, Carbon $openingAt, Carbon $lastDropOffAt): string
    {
        if ($now->lt($openingAt)) {
            return $openingAt->format('H:i');
        }

        if ($now->gte($lastDropOffAt)) {
            return $lastDropOffAt->format('H:i');
        }

        return $now->copy()->addMinutes(15)->format('H:i');
    }
}
