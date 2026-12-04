<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Mail\PaymentReceipt;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    public function create(): View
    {
        abort_unless(auth()->user()?->role === 'employee', 403);

        $customers = DB::table('customers')
            ->whereNull('deleted_at')
            ->select(['customer_id', 'name', 'contact_number', 'email'])
            ->orderBy('name')
            ->get();

        $services = DB::table('services')
            ->whereNull('deleted_at')
            ->orderBy('service_name')
            ->get(['service_id', 'service_name', 'base_price', 'price_unit', 'available_for']);

        return view('employee.records.create', ['customers' => $customers, 'services' => $services]);
    }


    private function paymentReceiptData(int $orderId, int $paymentId): ?array
    {
        $order = Order::query()
            ->withRecordDetails()
            ->where('laundry_orders.order_id', $orderId)
            ->first();
        $payment = DB::table('payments')
            ->where('order_id', $orderId)
            ->where('payment_id', $paymentId)
            ->first(['payment_id', 'payment_date', 'amount', 'payment_method', 'payment_status', 'reference_number']);

        if ($order === null || $payment === null) {
            return null;
        }

        return ['order' => $order, 'payment' => $payment];
    }



    private function sendPaymentReceiptEmail(int $orderId, int $paymentId): ?bool
    {
        $receipt = $this->paymentReceiptData($orderId, $paymentId);

        if ($receipt === null || blank($receipt['order']->customerEmail)) {
            return null;
        }

        try {
            Mail::to($receipt['order']->customerEmail)->send(
                new PaymentReceipt($receipt['order'], $receipt['payment']),
            );
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        return true;
    }


    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $weight = isset($validated['weight']) ? (float) $validated['weight'] : null;
        $selfServiceLoads = $validated['self_service_loads'] ?? null;
        $serviceQuantities = $validated['service_quantities'] ?? [];
        $selectedServices = DB::table('services')
            ->whereIn('service_id', $validated['services'])
            ->get(['service_id', 'service_name', 'base_price', 'price_unit', 'available_for']);
        $serviceUnits = $selectedServices->mapWithKeys(function (object $service) use ($weight, $selfServiceLoads, $serviceQuantities): array {
            $quantity = match ($service->service_name) {
                'Drop Off' => $weight,
                'Self Service' => (int) $selfServiceLoads,
                default => (int) ($serviceQuantities[$service->service_id] ?? 1),
            };

            return [$service->service_id => $quantity];
        });
        $serviceFees = $selectedServices->mapWithKeys(function (object $service) use ($weight, $serviceUnits): array {
            $fee = $service->service_name === 'Drop Off' && $weight !== null
                ? 175 + max((int) floor($weight) - 5, 0) * (float) $service->base_price
                : (float) $service->base_price * $serviceUnits[$service->service_id];

            return [$service->service_id => $fee];
        });
        $serviceFee = (float) $serviceFees->sum();
        $specialRequest = trim((string) ($validated['special_request'] ?? ''));
        $specialRequestPrice = (float) ($validated['special_request_price'] ?? 0);
        $total = $serviceFee + $specialRequestPrice;
        $amountPaid = (float) ($validated['amount_paid'] ?? 0);

        if (round($amountPaid * 100) > round($total * 100)) {
            throw ValidationException::withMessages([
                'amount_paid' => 'The amount paid cannot exceed the order total.',
            ]);
        }

        $orderCreatedAt = now();
        $paymentRecordedAt = now();
        $employeeName = $request->user()->name;

        $receipt = DB::transaction(function () use ($validated, $weight, $selfServiceLoads, $serviceUnits, $serviceFees, $total, $amountPaid, $orderCreatedAt, $paymentRecordedAt, $employeeName, $selectedServices, $specialRequest, $specialRequestPrice): array {
            if (isset($validated['customer_id'])) {
                $customer = DB::table('customers')
                    ->where('customer_id', $validated['customer_id'])
                    ->first(['customer_id', 'contact_number']);

                if ($customer === null || $customer->contact_number !== $validated['phone_number']) {
                    throw ValidationException::withMessages([
                        'phone_number' => 'The selected customer does not match this phone number. Choose the customer again.',
                    ]);
                }

                $customerId = (int) $customer->customer_id;
            } else {
                $existingCustomer = DB::table('customers')
                    ->where('contact_number', $validated['phone_number'])
                    ->lockForUpdate()
                    ->first(['customer_id']);

                if ($existingCustomer !== null) {
                    throw ValidationException::withMessages([
                        'phone_number' => 'This phone number is already registered. Choose the existing customer or enter a different number.',
                    ]);
                }

                $customerId = DB::table('customers')->insertGetId([
                    'name' => $validated['full_name'],
                    'contact_number' => $validated['phone_number'],
                    'email' => $validated['email'] ?? null,
                ]);
            }

            $orderId = DB::table('laundry_orders')->insertGetId([
                'customer_id' => $customerId,
                'user_id' => auth()->id(),
                'employee_name' => $employeeName,
                'order_date' => $orderCreatedAt->toDateString(),
                'order_time' => $orderCreatedAt->format('H:i:s'),
                'laundry_weight' => $weight,
                'order_type' => $validated['order_type'],
                'self_service_loads' => $selfServiceLoads,
                'total_amount' => $total,
                'amount_paid' => $amountPaid,
                'balance' => max($total - $amountPaid, 0),
                'order_status' => 'Processing',
                'pickup_date' => null,
            ]);

            if ($specialRequest !== '' || $specialRequestPrice > 0) {
                DB::table('special_requests')->insert([
                    'order_id' => $orderId,
                    'request_details' => $specialRequest,
                    'additional_fee' => $specialRequestPrice,
                ]);
            }

            foreach ($selectedServices as $service) {
                DB::table('order_services')->insert([
                    'order_id' => $orderId,
                    'service_id' => $service->service_id,
                    'quantity' => $service->service_name === 'Drop Off' ? 1 : $serviceUnits[$service->service_id],
                    'service_fee' => $serviceFees[$service->service_id],
                ]);
            }

            $paymentId = null;

            if ($amountPaid > 0) {
                $receiptNumber = $this->nextPaymentReference($paymentRecordedAt);
                $paymentId = DB::table('payments')->insertGetId([
                    'order_id' => $orderId,
                    'payment_date' => $paymentRecordedAt->toDateString(),
                    'amount' => $amountPaid,
                    'payment_method' => $validated['payment_method'],
                    'payment_status' => $amountPaid >= $total ? 'Paid' : 'Partial',
                    'reference_number' => $receiptNumber,
                ]);

                DB::table('claim_receipts')->insert([
                    'order_id' => $orderId,
                    'receipt_number' => $receiptNumber,
                    'issue_date' => $paymentRecordedAt->toDateString(),
                ]);
            }

            return [
                'order_id' => (int) $orderId,
                'payment_id' => $paymentId === null ? null : (int) $paymentId,
            ];
        });

        $emailSent = $receipt['payment_id'] === null
            ? null
            : $this->sendPaymentReceiptEmail($receipt['order_id'], $receipt['payment_id']);

        $redirect = redirect()->route('records.index')
            ->with('success', 'Order created successfully.')
            ->with('payment_receipt', $receipt);

        if ($emailSent === false) {
            $redirect->with('receipt_email_warning', 'The payment was recorded, but the receipt email could not be sent. Check the mail configuration.');
        }

        return $redirect;
    }


    private function nextPaymentReference(Carbon $paymentRecordedAt): string
    {
        $date = $paymentRecordedAt->toDateString();

        DB::table('payment_receipt_sequences')->insertOrIgnore([
            'receipt_date' => $date,
            'last_number' => 0,
        ]);

        $sequence = DB::table('payment_receipt_sequences')
            ->where('receipt_date', $date)
            ->lockForUpdate()
            ->first();
        $nextNumber = (int) $sequence->last_number + 1;

        DB::table('payment_receipt_sequences')
            ->where('receipt_date', $date)
            ->update(['last_number' => $nextNumber]);

        return $paymentRecordedAt->format('md-y').'-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }


}