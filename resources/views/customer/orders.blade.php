@php
    $filters = ['All' => $orders->count()];
    foreach (['Processing', 'Ready for Pickup', 'Completed'] as $status) {
        $filters[$status] = $orders->where('status', $status)->count();
    }
@endphp

<x-customer.shell title="I Laba U | Order history" :customer="$customer" active="orders">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer portal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Order history</h1>
        <p class="mt-2 max-w-xl text-sm leading-6 text-[#805c70]">Select an order to view its progress and details.</p>
    </div>

    <div class="mt-6 flex flex-wrap gap-2" role="group" aria-label="Filter orders by status" data-order-filters>
        @foreach ($filters as $label => $count)
            <button type="button" data-filter="{{ $label }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" class="card-entry-animation rounded-full border border-[#e8cbd9] bg-white px-4 py-2 text-xs font-bold text-[#642d4b] transition hover:border-[#d92d7d] hover:text-[#d92d7d] aria-pressed:border-[#d92d7d] aria-pressed:bg-[#d92d7d] aria-pressed:text-white aria-pressed:hover:text-white">
                {{ $label }} <span class="ml-1 opacity-70">{{ $count }}</span>
            </button>
        @endforeach
    </div>

    <div class="mt-6">
        <p class="mb-2 text-xs font-medium text-[#805c70]">{{ $orders->count() }} {{ \Illuminate\Support\Str::plural('order', $orders->count()) }}</p>
        <div class="hidden grid-cols-[1fr_1.5fr_1fr_1fr_1fr] gap-4 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-[#94677e] sm:grid">
            <span>Order number</span>
            <span>Services</span>
            <span>Order type</span>
            <span>Total amount</span>
            <span class="text-center">Status</span>
        </div>

        <div class="space-y-2" data-order-list>
            @forelse ($orders as $order)
                @php
                    $date = \Illuminate\Support\Carbon::parse($order['order_date']);
                    $summary = collect($order['items'])->map(fn ($item) => $item['name'].($item['quantity'] > 1 ? ' × '.$item['quantity'] : ''))->implode(', ');
                    $orderType = $order['order_type'] === 'Self Service'
                        ? $order['order_type'].' · '.$order['self_service_loads'].' '.((int) $order['self_service_loads'] === 1 ? 'load' : 'loads')
                        : $order['order_type'].' · '.($order['laundry_weight'] !== null ? number_format($order['laundry_weight'], 2).' kg' : 'Weight unavailable');
                @endphp
                <a href="{{ route('customer.orders.show', $order['order_id']) }}" data-status="{{ $order['status'] }}" class="card-entry-animation grid min-h-20 grid-cols-2 items-center gap-x-4 gap-y-3 rounded-2xl border border-pink-200 bg-white px-4 py-4 text-sm shadow-sm transition-colors hover:border-pink-300 hover:bg-pink-50/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-500 sm:grid-cols-[1fr_1.5fr_1fr_1fr_1fr] sm:gap-4 sm:px-5">
                    <span>
                        <span class="inline-flex rounded-md border border-pink-200 bg-pink-50 px-1.5 py-0.5 font-mono text-xs font-bold text-pink-800">Order #{{ $order['order_id'] }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $date->format('M j, Y') }}<span class="block">{{ \Illuminate\Support\Carbon::parse($order['order_time'])->format('g:i A') }}</span></span>
                    </span>
                    <span class="col-span-2 row-start-2 min-w-0 text-xs text-slate-700 sm:col-span-1 sm:row-auto">
                        <span class="block truncate">{{ $summary ?: 'No service details available' }}</span>
                    </span>
                    <span class="text-xs text-slate-600">{{ $orderType }}</span>
                    <span class="font-semibold text-slate-900">₱{{ number_format($order['total_amount'], 2) }}</span>
                    <span class="col-start-2 row-start-1 flex justify-start sm:col-start-5 sm:row-auto sm:justify-center">
                        <x-customer.status-badge :status="$order['status']" />
                    </span>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-pink-200 bg-white p-12 text-center text-sm text-[#805c70]">You have no orders yet. Drop off your laundry and it will show up here.</div>
            @endforelse
        </div>

        <p data-empty-state hidden class="mt-3 rounded-2xl border border-dashed border-pink-200 bg-white p-8 text-center text-sm text-[#805c70]">No orders with this status.</p>
    </div>

    <script>
        (() => {
            const buttons = document.querySelectorAll('[data-order-filters] [data-filter]');
            const items = document.querySelectorAll('[data-order-list] > [data-status]');
            const empty = document.querySelector('[data-empty-state]');

            buttons.forEach((button) => button.addEventListener('click', () => {
                const filter = button.dataset.filter;
                let visible = 0;

                buttons.forEach((filterButton) => filterButton.setAttribute('aria-pressed', String(filterButton === button)));
                items.forEach((item) => {
                    const show = filter === 'All' || item.dataset.status === filter;
                    item.hidden = !show;

                    if (show) {
                        visible++;
                    }
                });

                empty.hidden = visible > 0;
            }));
        })();
    </script>
</x-customer.shell>
