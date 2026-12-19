@php
    $filters = ['All' => $orders->count()];
    foreach (['Processing', 'Ready for Pickup', 'Completed', 'Cancelled'] as $status) {
        $filters[$status] = $orders->where('status', $status)->count();
    }
@endphp

<x-customer.shell title="I Laba U | Order history" :customer="$customer" active="orders">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer portal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Order history</h1>
        <p class="mt-2 max-w-xl text-sm leading-6 text-[#805c70]">Check the status of your laundry and open any order to see its full details.</p>
    </div>

    <div class="mt-6 flex flex-wrap gap-2" role="group" aria-label="Filter orders by status" data-order-filters>
        @foreach ($filters as $label => $count)
            <button type="button" data-filter="{{ $label }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="rounded-full border px-4 py-2 text-xs font-bold transition aria-pressed:border-[#d92d7d] aria-pressed:bg-[#d92d7d] aria-pressed:text-white border-[#e8cbd9] bg-white text-[#642d4b] hover:border-[#d92d7d] hover:text-[#d92d7d] aria-pressed:hover:text-white">
                {{ $label }} <span class="ml-1 opacity-70">{{ $count }}</span>
            </button>
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <p class="mt-6 rounded-2xl border border-dashed border-[#e8cbd9] bg-white p-8 text-center text-sm text-[#805c70]">You have no orders yet. Your laundry orders will appear here once the shop records them.</p>
    @endif

    <ol class="mt-6 space-y-4" data-order-list>
        @foreach ($orders as $order)
            @php
                $date = \Illuminate\Support\Carbon::parse($order['order_date']);
                $summary = collect($order['items'])->map(fn ($i) => $i['name'].($i['quantity'] > 1 ? ' × '.$i['quantity'] : ''))->implode(', ');
            @endphp
            <li id="order-{{ $order['order_id'] }}" data-status="{{ $order['status'] }}" class="scroll-mt-24 rounded-2xl border border-[#f1e2e9] bg-white shadow-sm target:ring-2 target:ring-[#d92d7d]/40">
                <div class="p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold">Order #{{ $order['order_id'] }}</h2>
                            <p class="mt-0.5 text-xs text-[#94677e]">{{ $date->format('M j, Y') }} · {{ $order['order_time'] ? \Illuminate\Support\Carbon::parse($order['order_time'])->format('g:i A') : 'Time unavailable' }} · {{ $order['order_type'] }}</p>
                        </div>
                        <x-customer.status-badge :status="$order['status']" />
                    </div>

                    <div class="mt-6"><x-customer.order-tracker :status="$order['status']" /></div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#f6e9ef] pt-4">
                        <p class="min-w-0 flex-1 text-sm text-[#805c70]">{{ $summary }}</p>
                        <p class="text-sm text-[#94677e]">Total <strong class="ml-1 text-base font-extrabold text-[#54263f]">₱{{ number_format($order['total_amount'], 2) }}</strong></p>
                    </div>
                </div>

                <details class="group border-t border-[#f6e9ef]">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-5 py-3.5 text-sm font-bold text-[#d92d7d] hover:bg-[#fff9fc] sm:px-6 [&::-webkit-details-marker]:hidden">
                        <span>Order details</span><i class="fa-solid fa-chevron-down text-xs transition group-open:rotate-180" aria-hidden="true"></i>
                    </summary>
                    <div class="grid gap-6 px-5 pb-6 pt-2 sm:px-6 md:grid-cols-2">
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-[.12em] text-[#c14c7f]">Services</h3>
                            <table class="mt-3 w-full text-sm">
                                <thead class="text-left text-xs text-[#94677e]"><tr><th class="pb-2 font-semibold">Item</th><th class="pb-2 text-center font-semibold">Qty</th><th class="pb-2 text-right font-semibold">Amount</th></tr></thead>
                                <tbody class="divide-y divide-[#f6e9ef]">
                                    @foreach ($order['items'] as $item)
                                        <tr><td class="py-2 pr-2">{{ $item['name'] }}</td><td class="py-2 text-center">{{ $item['quantity'] }}</td><td class="py-2 text-right">₱{{ number_format($item['service_fee'], 2) }}</td></tr>
                                    @endforeach
                                    @if ($order['special_request'] || $order['special_fee'] > 0)
                                        <tr><td class="py-2 pr-2" colspan="2">Special request
                                            @if ($order['special_request'])
                                                <span class="block text-xs text-[#94677e]">{{ $order['special_request'] }}</span>
                                            @endif
                                        </td><td class="py-2 text-right align-top">₱{{ number_format($order['special_fee'], 2) }}</td></tr>
                                    @endif
                                </tbody>
                            </table>
                            <dl class="mt-4 space-y-1.5 text-sm">
                                <div class="flex justify-between"><dt class="text-[#94677e]">Laundry weight</dt><dd class="font-semibold">{{ $order['laundry_weight'] ? number_format($order['laundry_weight'], 2).' kg' : 'N/A' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-[#94677e]">Pickup date</dt><dd class="font-semibold">{{ $order['pickup_date'] ? \Illuminate\Support\Carbon::parse($order['pickup_date'])->format('M j, Y') : '—' }}</dd></div>
                            </dl>
                        </div>
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-[.12em] text-[#c14c7f]">Payment</h3>
                            <dl class="mt-3 space-y-2 rounded-xl bg-[#fff9fc] p-4 text-sm">
                                @if ($order['storage_fee'] > 0)
                                    <div class="flex justify-between"><dt class="text-[#94677e]">Storage fee</dt><dd class="font-semibold">₱{{ number_format($order['storage_fee'], 2) }}</dd></div>
                                @endif
                                <div class="flex justify-between"><dt class="text-[#94677e]">Total amount</dt><dd class="font-semibold">₱{{ number_format($order['total_amount'], 2) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-[#94677e]">Amount paid</dt><dd class="font-semibold">₱{{ number_format($order['amount_paid'], 2) }}</dd></div>
                                <div class="flex justify-between border-t border-[#f1e2e9] pt-2"><dt class="font-bold">Balance</dt><dd class="font-extrabold {{ $order['balance'] > 0 ? 'text-[#d92d7d]' : 'text-emerald-700' }}">₱{{ number_format($order['balance'], 2) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-[#94677e]">Payment method</dt><dd class="font-semibold">{{ $order['payment_method'] ?? '—' }}</dd></div>
                            </dl>
                        </div>
                    </div>
                </details>
            </li>
        @endforeach
    </ol>

    <p data-empty-state hidden class="mt-6 rounded-2xl border border-dashed border-[#e8cbd9] bg-white p-8 text-center text-sm text-[#805c70]">No orders with this status.</p>

    <script>
        (() => {
            const buttons = document.querySelectorAll('[data-order-filters] [data-filter]');
            const items = document.querySelectorAll('[data-order-list] > li');
            const empty = document.querySelector('[data-empty-state]');
            buttons.forEach((button) => button.addEventListener('click', () => {
                const filter = button.dataset.filter;
                let visible = 0;
                buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
                items.forEach((item) => {
                    const show = filter === 'All' || item.dataset.status === filter;
                    item.hidden = !show;
                    if (show) visible++;
                });
                empty.hidden = visible > 0;
            }));
            const target = location.hash && document.querySelector(location.hash);
            const details = target && target.querySelector('details');
            if (details) details.open = true;
        })();
    </script>
</x-customer.shell>
