<?php

namespace App\Http\Controllers;

use App\Models\Order;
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
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $identifier = trim($validated['identifier']);
        $digits = preg_replace('/\D+/', '', $identifier);

        // Customers can sign in with their email address or their mobile number.
        $credentials = str_contains($identifier, '@')
            ? ['email' => mb_strtolower($identifier)]
            : ['contact_number' => $digits];

        if (($credentials['email'] ?? $credentials['contact_number']) === '' || ! Auth::guard('customer')->attempt([
            ...$credentials,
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
            'orders' => $this->ordersFor((int) $customer->customer_id),
        ]);
    }

    public function orders(Request $request): View
    {
        $customer = $request->user('customer');

        return view('customer.orders', [
            'customer' => $customer,
            'orders' => $this->ordersFor((int) $customer->customer_id),
        ]);
    }

    public function showOrder(Request $request, int $order): View
    {
        $customer = $request->user('customer');
        $orderDetails = $this->ordersFor((int) $customer->customer_id)
            ->firstWhere('order_id', $order);

        abort_if($orderDetails === null, 404);

        return view('customer.order-details', [
            'customer' => $customer,
            'order' => $orderDetails,
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login')->with('success', 'Signed out successfully.');
    }

    /**
     * The signed-in customer's own orders, newest first, shaped for the customer views.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function ordersFor(int $customerId): Collection
    {
        $orders = Order::query()
            ->withRecordDetails()
            ->where('laundry_orders.customer_id', $customerId)
            ->orderByDesc('laundry_orders.order_date')
            ->orderByDesc('laundry_orders.order_time')
            ->orderByDesc('laundry_orders.order_id')
            ->get();

        $orderIds = $orders->pluck('order_id');

        $items = DB::table('order_services')
            ->join('product_and_service', 'product_and_service.item_id', '=', 'order_services.item_id')
            ->whereIn('order_services.order_id', $orderIds)
            ->orderBy('order_services.order_service_id')
            ->get(['order_services.order_id', 'product_and_service.item_name as name', 'order_services.quantity', 'order_services.service_fee'])
            ->groupBy('order_id');

        $specialRequests = DB::table('special_requests')
            ->whereIn('order_id', $orderIds)
            ->where('additional_fee', '>', 0)
            ->get(['order_id', 'request_details', 'additional_fee'])
            ->groupBy('order_id');

        return $orders->map(function (Order $order) use ($items, $specialRequests): array {
            $lines = ($items[$order->order_id] ?? collect())->map(fn (object $item): array => [
                'name' => $item->name,
                'quantity' => (int) $item->quantity,
                'service_fee' => (float) $item->service_fee,
            ]);

            foreach ($specialRequests[$order->order_id] ?? [] as $request) {
                $lines->push([
                    'name' => 'Special request'.(filled($request->request_details) ? ': '.$request->request_details : ''),
                    'quantity' => 1,
                    'service_fee' => (float) $request->additional_fee,
                ]);
            }

            return [
                'order_id' => (int) $order->order_id,
                'order_date' => $order->order_date,
                'order_time' => $order->order_time ?? '00:00:00',
                'order_type' => $order->order_type,
                'self_service_loads' => $order->self_service_loads !== null ? (int) $order->self_service_loads : null,
                'laundry_weight' => $order->weight !== null ? (float) $order->weight : null,
                'status' => $order->status,
                'pickup_date' => $order->pickup_date,
                'storage_fee' => (float) $order->storage_fee,
                'payment_method' => $order->paymentMethod,
                'total_amount' => (float) $order->total_amount,
                'amount_paid' => (float) $order->amount_paid,
                'balance' => (float) $order->balance,
                'items' => $lines->values()->all(),
            ];
        })->values();
    }
}
