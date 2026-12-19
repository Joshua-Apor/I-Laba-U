<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('customer.portal');
        }

        return view('auth.customer-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = mb_strtolower(trim($validated['identifier']));

        if (! Auth::guard('customer')->attempt([
            'email' => $email,
            'password' => $validated['password'],
        ])) {
            return back()
                ->withErrors(['identifier' => 'Those customer sign-in details do not match our records.'])
                ->onlyInput('identifier');
        }

        $request->session()->regenerate();

        return redirect()->route('customer.portal')->with('success', 'Signed in successfully.');
    }

    public function portal(Request $request): View
    {
        $customer = $request->user('customer');

        return view('customer.portal', [
            'customer' => $customer,
            'orders' => $this->ordersFor((int) $customer->getKey()),
        ]);
    }

    public function orders(Request $request): View
    {
        $customer = $request->user('customer');

        return view('customer.orders', [
            'customer' => $customer,
            'orders' => $this->ordersFor((int) $customer->getKey()),
        ]);
    }

    /**
     * The signed-in customer's own orders (newest first) with their services and payment summary.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function ordersFor(int $customerId): Collection
    {
        $orders = DB::table('laundry_orders')
            ->where('customer_id', $customerId)
            ->orderByDesc('order_date')
            ->orderByDesc('order_time')
            ->orderByDesc('order_id')
            ->get();

        if ($orders->isEmpty()) {
            return collect();
        }

        $orderIds = $orders->pluck('order_id');

        $items = DB::table('order_services')
            ->join('product_and_service', 'product_and_service.item_id', '=', 'order_services.item_id')
            ->whereIn('order_services.order_id', $orderIds)
            ->orderBy('order_services.order_service_id')
            ->get(['order_services.order_id', 'product_and_service.item_name', 'order_services.quantity', 'order_services.service_fee'])
            ->groupBy('order_id');

        $requests = DB::table('special_requests')
            ->whereIn('order_id', $orderIds)
            ->orderBy('request_id')
            ->get()
            ->groupBy('order_id');

        $paymentMethods = DB::table('payments')
            ->whereIn('order_id', $orderIds)
            ->orderBy('payment_date')
            ->orderBy('payment_id')
            ->get(['order_id', 'payment_method'])
            ->groupBy('order_id');

        return $orders->map(function (object $order) use ($items, $requests, $paymentMethods): array {
            $request = $requests->get($order->order_id)?->first();

            return [
                'order_id' => (int) $order->order_id,
                'order_date' => $order->order_date,
                'order_time' => $order->order_time,
                'order_type' => $order->order_type,
                'laundry_weight' => $order->laundry_weight !== null ? (float) $order->laundry_weight : null,
                'status' => $order->order_status,
                'pickup_date' => $order->pickup_date,
                'storage_fee' => (float) $order->storage_fee,
                'payment_method' => $paymentMethods->get($order->order_id)?->pluck('payment_method')->unique()->implode(', ') ?: null,
                'total_amount' => (float) $order->total_amount,
                'amount_paid' => (float) $order->amount_paid,
                'balance' => (float) $order->balance,
                'special_request' => $request?->request_details ?: null,
                'special_fee' => (float) ($request->additional_fee ?? 0),
                'items' => ($items->get($order->order_id) ?? collect())->map(fn (object $item): array => [
                    'name' => $item->item_name,
                    'quantity' => (int) $item->quantity,
                    'service_fee' => (float) $item->service_fee, // line total (unit price x quantity)
                ])->all(),
            ];
        });
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login')->with('success', 'Signed out successfully.');
    }
}
