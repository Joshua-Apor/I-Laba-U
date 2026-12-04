@props(['order', 'editable' => false])

@php
    $statusColor = match ($order->status) {
        'Processing' => 'bg-amber-100 text-amber-800',
        'Ready for Pickup' => 'bg-sky-100 text-sky-800',
        'Completed' => 'bg-emerald-100 text-emerald-800',
        'Cancelled' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-600',
    };
    $nextStatus = match ($order->status) {
        'Processing' => 'Ready for Pickup',
        'Ready for Pickup' => 'Completed',
        default => null,
    };
    $hasOutstandingBalance = (float) $order->balance > 0;
@endphp

<div @class(['relative z-20 flex min-w-0 flex-col gap-2', 'items-end sm:items-start' => $editable, 'items-center' => ! $editable, 'pointer-events-none' => ! $editable])>
    <span @class(['inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold', $statusColor])>
        {{ $order->status }}
    </span>
</div>

