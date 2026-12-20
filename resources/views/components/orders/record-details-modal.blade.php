@props(['order', 'backModalId' => null])

@php
    $recordPayments = $order->recordPayments ?? collect();
@endphp

<x-modal :id="'record-details-'.$order->order_id" :title="'Order #'.$order->order_id" :data-history-detail-modal="$backModalId">
    <div class="space-y-5">
        <section>
            <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-slate-800">
                <i class="fa-solid fa-user text-[#d92d7d]" aria-hidden="true"></i>
                Customer information
            </h3>
            <div class="grid grid-cols-2 gap-2 sm:gap-3">
                <div class="flex min-w-0 items-start gap-2 rounded-xl border border-pink-100 bg-pink-50/70 p-2 sm:gap-3 sm:p-3">
                    <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-full bg-white text-xs font-bold text-[#d92d7d] shadow-sm">
                        @if ($order->customerProfilePicturePath)
                            <img src="{{ asset('storage/'.$order->customerProfilePicturePath) }}" alt="" class="size-full object-cover">
                        @else
                            {{ mb_strtoupper(mb_substr(preg_replace('/\s+/u', '', (string) $order->fullname), 0, 2)) }}
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-medium leading-tight text-slate-500 sm:text-xs">Customer name</p>
                        <p class="mt-1 break-words text-xs font-semibold leading-tight text-slate-900 sm:text-sm">{{ $order->fullname ?: 'Customer unavailable' }}</p>
                    </div>
                </div>
                <x-orders.info-item label="Phone number" icon="fa-phone">{{ $order->phoneNumber }}</x-orders.info-item>
                <div class="col-span-2">
                    <x-orders.info-item label="Email" icon="fa-envelope">{{ $order->customerEmail }}</x-orders.info-item>
                </div>
            </div>
        </section>

        <details class="group rounded-xl border border-pink-100 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 text-sm font-bold text-slate-800 marker:content-none">
                <span class="flex items-center gap-2"><i class="fa-solid fa-shirt text-[#d92d7d]" aria-hidden="true"></i>Order information</span>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform group-open:rotate-180" aria-hidden="true"></i>
            </summary>
            <div class="grid grid-cols-2 gap-2 border-t border-pink-100 p-3 sm:gap-3 sm:p-4">
                <x-orders.info-item label="Status" icon="fa-circle-check">{{ $order->status }}</x-orders.info-item>
                <x-orders.info-item :label="$order->order_type === 'Self Service' ? 'Self service loads' : 'Drop off weight'" icon="fa-weight-scale">{{ $order->order_type === 'Self Service' ? $order->self_service_loads.' loads' : number_format((float) $order->weight, 2).' kg' }}</x-orders.info-item>
                @if ($order->status === 'Processing' && ($order->estimatedEnd ?? null))
                    <x-orders.info-item label="Estimated ready" icon="fa-hourglass-half">{{ $order->estimatedEnd->format('M j, g:i A') }} ({{ \App\Services\OrderEstimateService::formatMinutes((int) $order->estimated_minutes) }} wash)</x-orders.info-item>
                @endif
                <x-orders.info-item label="Order date" icon="fa-calendar-days">{{ $order->order_date }}</x-orders.info-item>
                <x-orders.info-item label="Order time" icon="fa-clock">{{ $order->order_time ? \Illuminate\Support\Carbon::parse($order->order_time)->format('g:i A') : 'Time unavailable' }}</x-orders.info-item>
                <x-orders.info-item label="Pickup date" icon="fa-calendar-check">{{ $order->pickup_date }}</x-orders.info-item>
                <div class="sm:col-span-2">
                    <x-orders.info-item label="Services" icon="fa-soap">{{ $order->services }}</x-orders.info-item>
                </div>
                @if (filled($order->specialRequest))
                    <div class="col-span-2">
                        <x-orders.info-item label="Special request" icon="fa-note-sticky">{{ $order->specialRequest }}</x-orders.info-item>
                    </div>
                @endif
                <div class="col-span-2">
                    <x-orders.info-item label="Recorded by" icon="fa-user-gear">{{ $order->employeeName }}</x-orders.info-item>
                </div>
            </div>
        </details>

        <details class="group rounded-xl border border-pink-100 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 text-sm font-bold text-slate-800 marker:content-none">
                <span class="flex items-center gap-2"><i class="fa-solid fa-credit-card text-[#d92d7d]" aria-hidden="true"></i>Payment information</span>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400 transition-transform group-open:rotate-180" aria-hidden="true"></i>
            </summary>
            <div class="grid grid-cols-2 gap-2 border-t border-pink-100 p-3 sm:gap-3 sm:p-4">
                <x-orders.info-item label="Total amount" icon="fa-receipt">₱{{ number_format((float) $order->total_amount, 2) }}</x-orders.info-item>
                @if ((float) $order->storage_fee > 0)
                    <x-orders.info-item label="Storage fee" icon="fa-box">PHP {{ number_format((float) $order->storage_fee, 2) }}</x-orders.info-item>
                @endif
                <x-orders.info-item label="Amount paid" icon="fa-money-bill-wave">₱{{ number_format((float) $order->amount_paid, 2) }}</x-orders.info-item>
                <x-orders.info-item label="Balance" icon="fa-wallet">₱{{ number_format((float) $order->balance, 2) }}@if ((float) $order->balance <= 0 && filled($order->initialPaymentMethod) && $order->initialPaymentMethod !== $order->paymentMethod) - {{ $order->paymentMethod }}@endif</x-orders.info-item>
                <x-orders.info-item label="Payment method" icon="fa-credit-card">{{ $order->initialPaymentMethod ?: $order->paymentMethod }}</x-orders.info-item>
                <x-orders.info-item label="Payment status" icon="fa-circle-info">{{ $order->paymentStatus }}</x-orders.info-item>
                <x-orders.info-item label="Payment date" icon="fa-calendar-day">{{ $order->paymentDate }}</x-orders.info-item>
                @if ($order->balancePaymentId !== null)
                    <div class="col-span-2 grid grid-cols-2 gap-2 sm:gap-3">
                        <x-orders.info-item label="Initial payment reference" icon="fa-hashtag">{{ $order->initialReferenceNumber }}</x-orders.info-item>
                        <x-orders.info-item label="Balance payment reference" icon="fa-hashtag">{{ $order->balancePaymentReferenceNumber }}</x-orders.info-item>
                    </div>
                @else
                    <div class="col-span-2">
                        <x-orders.info-item label="Initial payment reference" icon="fa-hashtag">{{ $order->initialReferenceNumber }}</x-orders.info-item>
                    </div>
                @endif
            </div>
        </details>

        <section class="space-y-3 rounded-xl border border-pink-100 bg-pink-50/70 p-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Payment receipts</h3>
                <p class="mt-1 text-xs text-slate-600">Open the receipt for each payment recorded for this order.</p>
            </div>
            @if ($recordPayments->count() > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($recordPayments as $payment)
                        <button type="button" data-modal-trigger data-modal-loading-trigger data-modal-target="payment-receipt-{{ $order->order_id }}-{{ $payment->payment_id }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-pink-200 bg-white px-3 py-2 text-xs font-bold text-pink-700 transition-colors hover:bg-pink-100">
                            <span data-loading-spinner class="hidden size-3 animate-spin rounded-full border-2 border-pink-200 border-t-[#d92d7d]" aria-hidden="true"></span>
                            <span>{{ $loop->first ? 'View Partial' : 'View Full' }}</span>
                        </button>
                    @endforeach
                </div>
            @else
                <button type="button" data-modal-trigger data-modal-loading-trigger data-modal-target="order-receipt-{{ $order->order_id }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-pink-200 bg-white px-3 py-2 text-xs font-bold text-pink-700 transition-colors hover:bg-pink-100">
                    <span data-loading-spinner class="hidden size-3 animate-spin rounded-full border-2 border-pink-200 border-t-[#d92d7d]" aria-hidden="true"></span>
                    <span>View Receipt</span>
                </button>
            @endif
        </section>

        @if ($backModalId)
            <div class="flex justify-start border-t border-slate-100 pt-4">
                <button type="button" data-modal-back-target="{{ $backModalId }}" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Back</button>
            </div>
        @endif

    </div>
</x-modal>
@if ($recordPayments->isNotEmpty())
    <x-orders.payment-receipt-modal
        :order="$order"
        :payment="$recordPayments->last()"
        :id="'order-receipt-'.$order->order_id" />
@else
    <x-orders.order-receipt-modal :order="$order" :back-modal-id="$backModalId" />
@endif

