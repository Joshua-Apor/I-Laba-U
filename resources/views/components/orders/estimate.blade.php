@props(['order'])

@if ($order->status === 'Processing' && $order->estimatedEnd)
    <span class="mt-1 block text-xs font-medium text-amber-700" data-estimate-end="{{ $order->estimatedEnd->toIso8601String() }}" data-estimate-start="{{ $order->estimatedStart->toIso8601String() }}">
        <i class="fa-regular fa-clock" aria-hidden="true"></i>
        Est. ready {{ $order->estimatedEnd->format('g:i A') }}
        <span class="block text-slate-500" data-estimate-countdown></span>
    </span>
@endif
