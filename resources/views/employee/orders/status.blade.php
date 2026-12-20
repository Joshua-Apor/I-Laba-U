<x-layout>
    <div class="mx-auto max-w-6xl space-y-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Update Order Status</h1>
                <p class="text-sm text-slate-500">Active orders in Processing or Ready for Pickup.</p>
            </div>
            <p class="text-sm font-medium text-slate-500">Active orders in Processing or Ready for Pickup.</p>
        </div>

        <form method="GET" action="{{ route('employee.orders.status') }}" class="flex flex-col gap-3 rounded-2xl border border-pink-200 bg-white p-4 shadow-sm sm:flex-row sm:items-end" data-order-filter-form>
            <div class="grow">
                <label for="order-status-search" class="mb-1 block text-xs font-semibold text-slate-700">Search active orders</label>
                <input id="order-status-search" type="search" name="search" value="{{ $search }}" placeholder="Order ID, customer name, or phone" class="w-full rounded-lg border border-pink-200 bg-white px-4 py-2 text-sm text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-pink-300">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-lg bg-[#d92d7d] px-4 py-2 text-sm font-bold text-white transition-colors hover:bg-[#bd2169]">Search</button>
                @if ($search !== '')
                    <a href="{{ route('employee.orders.status') }}" class="rounded-lg border border-pink-200 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-pink-50">Clear</a>
                @endif
            </div>
        </form>

        <div data-order-results class="space-y-2 transition-opacity aria-busy:opacity-60" aria-busy="false">
        <p class="mb-2 text-xs font-medium text-slate-700">Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} orders</p>
        <div class="hidden grid-cols-[1.1fr_1.4fr_1fr_1.2fr_1fr] gap-4 px-5 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 sm:grid">
            <span>Order Number</span>
            <span>Customer Name</span>
            <span>Laundry Weight/Loads</span>
            <span>Total Amount</span>
            <span class="text-center">Status</span>
        </div>

        <div class="space-y-2">
            @php
                $timelineGroups = $orders->getCollection()->groupBy(function ($order) {
                    $date = \Illuminate\Support\Carbon::parse($order->order_date);

                    return $date->lt(now()->startOfYear()) ? $date->format('Y') : $date->toDateString();
                })->sortKeysDesc();
            @endphp
            @forelse ($timelineGroups as $timelineKey => $timelineOrders)
                <section class="space-y-2" aria-label="Order activity date group">
                    <x-timeline-divider :date-key="$timelineKey" />
                    @foreach ($timelineOrders as $order)
                <div class="relative">
                    <div class="card-entry-animation relative grid min-h-20 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-3 rounded-2xl border border-pink-200 bg-white px-4 py-4 text-sm shadow-sm transition-colors hover:border-pink-300 hover:bg-pink-50/40 sm:grid-cols-[1.1fr_1.4fr_1fr_1.2fr_1fr] sm:gap-4 sm:px-5">
                        <button type="button" data-modal-trigger data-modal-target="record-details-{{ $order->order_id }}" aria-label="View details for order {{ $order->order_id }}" class="absolute inset-0 z-10 rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-pink-500"></button>

                        <span class="pointer-events-none relative z-0">
                            <span class="inline-flex rounded-md border border-pink-200 bg-pink-50 px-1.5 py-0.5 font-mono text-xs font-bold text-pink-800">Order #{{ $order->order_id }}</span>
                            <span class="mt-1 block font-sans text-xs text-slate-500">
                                {{ \Illuminate\Support\Carbon::parse($order->order_date)->format('M j, Y') }}
                                <span class="block">{{ $order->order_time ? \Illuminate\Support\Carbon::parse($order->order_time)->format('g:i A') : 'Time unavailable' }}</span>
                            </span>
                        </span>

                        <span class="pointer-events-none relative z-0 col-span-full row-start-2 min-w-0 sm:row-auto sm:col-span-1">
                            <span class="flex min-w-0 items-center gap-2 font-medium text-slate-900">
                                <span class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full bg-pink-50 text-[10px] font-bold text-[#d92d7d]">
                                    @if ($order->customerProfilePicturePath)
                                        <img src="{{ asset('storage/'.$order->customerProfilePicturePath) }}" alt="" class="size-full object-cover">
                                    @else
                                        {{ mb_strtoupper(mb_substr(preg_replace('/\s+/u', '', (string) $order->fullname), 0, 2)) }}
                                    @endif
                                </span>
                                <span class="block truncate">{{ $order->fullname }}</span>
                            </span>
                            <span class="block truncate text-xs text-slate-500">{{ $order->phoneNumber }}</span>
                        </span>

                        <span class="pointer-events-none relative z-0 text-slate-600">
                            @if ($order->order_type === 'Self Service')
                                {{ $order->self_service_loads }} {{ (int) $order->self_service_loads === 1 ? 'load' : 'loads' }}
                            @else
                                {{ $order->weight }} kg
                            @endif
                            <x-orders.estimate :order="$order" />
                        </span>

                        <span class="pointer-events-none relative z-0 text-right font-semibold text-slate-900 sm:text-left">&#8369;{{ number_format((float) $order->total_amount, 2) }}</span>

                        <div class="relative z-20 col-start-2 row-start-1 flex justify-start sm:col-start-5 sm:row-auto sm:justify-center">
                            <x-orders.status-control :order="$order" />
                        </div>
                    </div>
                    <x-orders.record-details-modal :order="$order" />
                </div>
                    @endforeach
                </section>
            @empty
                <div class="rounded-2xl border border-pink-100 bg-white p-12 text-center text-sm text-slate-400">
                    {{ $search === '' ? 'No active orders need a status update.' : 'No active orders matched your search.' }}
                </div>
            @endforelse
        </div>

        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs font-medium text-slate-700">Showing {{ $orders->firstItem() ?? 0 }} to {{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }} orders</p>
            <div class="flex justify-center [&_[aria-current=page]>span]:rounded-lg [&_[aria-current=page]>span]:border-[#d92d7d] [&_[aria-current=page]>span]:bg-[#d92d7d] [&_[aria-current=page]>span]:text-white [&_a]:rounded-lg [&_a:hover]:bg-pink-50 [&_a:hover]:text-[#d92d7d] sm:justify-end">
                {{ $orders->links() }}
            </div>
        </div>
        </div>
    </div>

    @if ($receipt)
        <x-orders.payment-receipt-modal :order="$receipt['order']" :payment="$receipt['payment']" />
    @endif
</x-layout>

