@php
    $firstName = \Illuminate\Support\Str::of($customer->name)->trim()->before(' ');
    $active = $orders->whereIn('status', ['Processing', 'Ready for Pickup'])->values();
    $stats = [
        ['Processing', $orders->where('status', 'Processing')->count(), 'fa-shirt', 'bg-amber-50 text-amber-700'],
        ['Ready for pickup', $orders->where('status', 'Ready for Pickup')->count(), 'fa-bag-shopping', 'bg-pink-50 text-[#d92d7d]'],
        ['Completed', $orders->where('status', 'Completed')->count(), 'fa-circle-check', 'bg-emerald-50 text-emerald-700'],
        ['Balance due', '₱'.number_format($orders->where('status', '!=', 'Cancelled')->sum('balance'), 2), 'fa-peso-sign', 'bg-[#fff0f7] text-[#d92d7d]'],
    ];
@endphp

<x-customer.shell title="I Laba U | Customer homepage" :customer="$customer" active="home">
    <section class="card-entry-animation relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-[#d92d7d] to-[#a81b60] p-7 text-white shadow-[0_28px_80px_-30px_rgba(168,27,96,.55)] sm:p-10">
        <div class="pointer-events-none absolute -right-10 -top-12 size-56 rounded-full bg-white/10" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-16 right-24 size-40 rounded-full bg-white/10" aria-hidden="true"></div>
        <p class="text-xs font-bold uppercase tracking-[.16em] text-pink-100">Welcome back</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">Hi, {{ $firstName }}!</h1>
        <p class="mt-3 max-w-xl text-sm leading-6 text-pink-50 sm:text-base">
            @if ($active->isNotEmpty())
                You have {{ $active->count() }} {{ \Illuminate\Support\Str::plural('order', $active->count()) }} in progress. Track them below.
            @else
                You have no orders in progress right now.
            @endif
        </p>
        <a href="{{ route('customer.orders') }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-5 py-3 text-sm font-bold text-[#bd2169] shadow-sm transition hover:bg-pink-50">View order history <span aria-hidden="true">&rarr;</span></a>
    </section>

    <section class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4 sm:gap-4" aria-label="Order summary">
        @foreach ($stats as [$label, $value, $icon, $tone])
            <div class="card-entry-animation rounded-2xl border border-[#f1e2e9] bg-white p-4 shadow-sm sm:p-5">
                <span class="grid size-10 place-items-center rounded-xl {{ $tone }}"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i></span>
                <p class="mt-3 text-2xl font-extrabold tracking-tight">{{ $value }}</p>
                <p class="text-xs font-semibold text-[#94677e]">{{ $label }}</p>
            </div>
        @endforeach
    </section>

    <section class="mt-10" aria-labelledby="current-orders">
        <h2 id="current-orders" class="text-xl font-extrabold tracking-tight">Current orders</h2>
        <div class="mt-4 grid gap-4 lg:grid-cols-2">
            @forelse ($active as $order)
                <article class="card-entry-animation rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-extrabold">Order #{{ $order['order_id'] }}</h3>
                            <p class="mt-0.5 text-xs text-[#94677e]">{{ \Illuminate\Support\Carbon::parse($order['order_date'])->format('M j, Y') }} · {{ \Illuminate\Support\Carbon::parse($order['order_time'])->format('g:i A') }} · {{ $order['order_type'] }}</p>
                        </div>
                        <x-customer.status-badge :status="$order['status']" />
                    </div>
                    <div class="mt-6"><x-customer.order-tracker :status="$order['status']" /></div>
                    <div class="mt-5 flex items-center justify-between border-t border-[#f6e9ef] pt-4 text-sm">
                        <span class="text-[#94677e]">Balance <strong class="ml-1 text-[#54263f]">₱{{ number_format($order['balance'], 2) }}</strong></span>
                        <a href="{{ route('customer.orders.show', $order['order_id']) }}" class="font-bold text-[#d92d7d] hover:text-[#bd2169]">View details <span aria-hidden="true">&rarr;</span></a>
                    </div>
                </article>
            @empty
                <p class="card-entry-animation rounded-2xl border border-dashed border-[#e8cbd9] bg-white p-8 text-center text-sm text-[#805c70] lg:col-span-2">No orders in progress. Drop off your laundry and it will show up here.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-10" aria-labelledby="recent-orders">
        <div class="flex items-end justify-between gap-3">
            <h2 id="recent-orders" class="text-xl font-extrabold tracking-tight">Recent orders</h2>
            <a href="{{ route('customer.orders') }}" class="text-sm font-bold text-[#d92d7d] hover:text-[#bd2169]">See all <span aria-hidden="true">&rarr;</span></a>
        </div>
        @if ($orders->isEmpty())
            <p class="mt-4 rounded-2xl border border-dashed border-[#e8cbd9] bg-white p-8 text-center text-sm text-[#805c70]">You have no orders yet.</p>
        @endif
        <ul class="mt-4 divide-y divide-[#f6e9ef] overflow-hidden rounded-2xl border border-[#f1e2e9] bg-white shadow-sm" data-customer-order-list>
            @foreach ($orders->take(4) as $order)
                <li class="card-entry-animation">
                    <a href="{{ route('customer.orders.show', $order['order_id']) }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-4 transition hover:bg-[#fff9fc]">
                        <div>
                            <p class="text-sm font-bold">Order #{{ $order['order_id'] }}</p>
                            <p class="text-xs text-[#94677e]">{{ \Illuminate\Support\Carbon::parse($order['order_date'])->format('M j, Y') }} · {{ collect($order['items'])->pluck('name')->implode(', ') }}</p>
                        </div>
                        <div class="flex items-center gap-4">
                            <span class="text-sm font-extrabold">₱{{ number_format($order['total_amount'], 2) }}</span>
                            <x-customer.status-badge :status="$order['status']" />
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</x-customer.shell>
