@props(['status'])

@php
    $styles = match ($status) {
        'Processing' => ['bg-amber-50 text-amber-800 ring-amber-200', 'fa-spinner'],
        'Ready for Pickup' => ['bg-pink-50 text-[#bd2169] ring-pink-200', 'fa-bag-shopping'],
        'Completed' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'fa-circle-check'],
        'Cancelled' => ['bg-rose-50 text-rose-700 ring-rose-200', 'fa-ban'],
        default => ['bg-slate-100 text-slate-600 ring-slate-200', 'fa-circle'],
    };
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-3 py-1 text-xs font-bold ring-1 ring-inset', $styles[0]]) }}>
    <i class="fa-solid {{ $styles[1] }} text-[0.7rem]" aria-hidden="true"></i>{{ $status }}
</span>
