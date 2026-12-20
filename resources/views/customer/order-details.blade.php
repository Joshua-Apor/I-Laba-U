@php
    $date = \Illuminate\Support\Carbon::parse($order['order_date']);
    $time = \Illuminate\Support\Carbon::parse($order['order_time']);
    $summary = collect($order['items'])->map(fn ($item) => $item['name'].($item['quantity'] > 1 ? ' × '.$item['quantity'] : ''))->implode(', ');
@endphp

<x-customer.shell title="I Laba U | Order #{{ $order['order_id'] }}" :customer="$customer" active="orders">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Order details</p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Order #{{ $order['order_id'] }}</h1>
        </div>
        <a href="{{ route('customer.orders') }}" class="inline-flex items-center gap-2 rounded-full border border-pink-200 bg-white px-4 py-2 text-sm font-semibold text-[#642d4b] transition hover:bg-pink-50">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            Back to order history
        </a>
    </div>

    <section class="card-entry-animation mt-6 rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-sm font-extrabold">{{ $date->format('M j, Y') }} · {{ $time->format('g:i A') }}</p>
                <p class="mt-1 text-xs text-[#94677e]">{{ $order['order_type'] }}</p>
            </div>
            <x-customer.status-badge :status="$order['status']" />
        </div>

        <div class="mt-6">
            <x-customer.order-tracker :status="$order['status']" />
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#f6e9ef] pt-4">
            <p class="min-w-0 flex-1 text-sm text-[#805c70]">{{ $summary ?: 'No service details available' }}</p>
            <p class="text-sm text-[#94677e]">Total <strong class="ml-1 text-base font-extrabold text-[#54263f]">₱{{ number_format($order['total_amount'], 2) }}</strong></p>
        </div>
    </section>

    <section class="mt-4 grid gap-4 sm:grid-cols-2" aria-label="Order information and payment">
        <div class="card-entry-animation rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-sm font-extrabold">Order information</h2>
            <table class="mt-4 w-full text-sm">
                <thead class="text-left text-xs text-[#94677e]">
                    <tr><th class="pb-2 font-semibold">Item</th><th class="pb-2 text-center font-semibold">Qty</th><th class="pb-2 text-right font-semibold">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-[#f6e9ef]">
                    @foreach ($order['items'] as $item)
                        <tr>
                            <td class="py-2 pr-2">{{ $item['name'] }}</td>
                            <td class="py-2 text-center">{{ $item['quantity'] }}</td>
                            <td class="py-2 text-right">₱{{ number_format($item['service_fee'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <dl class="mt-4 space-y-2 border-t border-[#f6e9ef] pt-4 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Order type</dt><dd class="text-right font-semibold">{{ $order['order_type'] }}</dd></div>
                @if ($order['order_type'] === 'Self Service')
                    <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Loads</dt><dd class="font-semibold">{{ $order['self_service_loads'] ?? 'N/A' }}</dd></div>
                @else
                    <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Laundry weight</dt><dd class="font-semibold">{{ $order['laundry_weight'] !== null ? number_format($order['laundry_weight'], 2).' kg' : 'N/A' }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Pickup date</dt><dd class="text-right font-semibold">{{ $order['pickup_date'] ? \Illuminate\Support\Carbon::parse($order['pickup_date'])->format('M j, Y') : 'Not recorded' }}</dd></div>
            </dl>
        </div>

        <div class="card-entry-animation rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-sm font-extrabold">Payment summary</h2>
            <dl class="mt-4 space-y-3 rounded-xl bg-[#fff9fc] p-4 text-sm">
                @if ($order['storage_fee'] > 0)
                    <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Storage fee</dt><dd class="font-semibold">₱{{ number_format($order['storage_fee'], 2) }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Total amount</dt><dd class="font-semibold">₱{{ number_format($order['total_amount'], 2) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Amount paid</dt><dd class="font-semibold">₱{{ number_format($order['amount_paid'], 2) }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-[#f1e2e9] pt-3"><dt class="font-bold">Balance</dt><dd class="font-extrabold {{ $order['balance'] > 0 ? 'text-[#d92d7d]' : 'text-emerald-700' }}">₱{{ number_format($order['balance'], 2) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-[#94677e]">Payment method</dt><dd class="text-right font-semibold">{{ $order['payment_method'] ?? 'Not recorded' }}</dd></div>
            </dl>
        </div>
    </section>
</x-customer.shell>
