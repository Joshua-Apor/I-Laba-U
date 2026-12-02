@props([
'customerId',
'name' => '',
'phone' => '',
'email' => null,
'orderTotal' => 0,
'priceTotal' => '0.00',
'firstOrderDate',
'modalId',
'historyUrl',
])

@php
    $formattedPhone = preg_replace('/^(09\d{2})(\d{3})(\d{4})$/', '$1-$2-$3', preg_replace('/\D+/', '', (string) $phone));
@endphp

<button
    type="button"
    data-modal-trigger
    data-modal-target="{{ $modalId }}"
    aria-label="View details for {{ $name }}"
    class="card-entry-animation group relative flex min-h-20 w-full items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-3 py-2.5 text-left shadow-sm transition-[border-color,box-shadow,transform] hover:-translate-y-0.5 hover:border-[#168cff]/50 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#168cff] disabled:cursor-wait sm:min-h-24 sm:px-4">
    <span class="flex min-w-0 items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-sky-50 text-sm font-bold text-[#168cff] ring-1 ring-sky-100" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($name), 0, 2)) }}</span>
        <span class="min-w-0">
            <span class="block truncate text-base font-bold leading-tight text-slate-900">{{ $name }}</span>
        </span>
    </span>
    <span class="flex shrink-0 items-center gap-3 sm:gap-6">
        <span class="text-right">
            <span class="block text-sm font-bold text-slate-800">{{ $orderTotal }} order{{ $orderTotal == 1 ? '' : 's' }}</span>
            <span class="mt-1 block whitespace-nowrap text-xs text-slate-500">₱{{ $priceTotal }} spent</span>
        </span>
        <i class="fa-solid fa-chevron-right text-xs text-slate-300 transition-transform group-hover:translate-x-0.5 group-hover:text-[#168cff]" aria-hidden="true"></i>
    </span>
    <span data-loading-spinner class="absolute right-3 top-3 hidden size-4 animate-spin rounded-full border-2 border-sky-200 border-t-[#168cff]" aria-hidden="true"></span>
    <span data-loading-text class="sr-only">View Details</span>
</button>

<x-modal :id="$modalId" title="Customer details">
    <div class="mb-5">
        <p class="text-xs font-medium text-slate-500">First order</p>
        <p class="mt-1 text-sm font-semibold text-slate-900">{{ \Illuminate\Support\Carbon::parse($firstOrderDate)->format('F j, Y') }}</p>
    </div>
    <dl class="grid grid-cols-2 gap-3">
        <div class="col-span-2 rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium text-slate-500">Customer name</dt>
            <dd class="mt-1 text-base font-bold leading-tight text-slate-900">
                {{ $name }}
            </dd>
        </div>
        <div class="col-span-2 rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium text-slate-500">Phone number</dt>
            <dd class="mt-1 flex items-center gap-1.5 text-sm font-semibold text-slate-900"><i class="fa-solid fa-phone text-[#168cff]" aria-hidden="true"></i>{{ $formattedPhone }}</dd>
        </div>
        <div class="col-span-2 rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium text-slate-500">Email</dt>
            <dd class="mt-1 break-words text-sm font-semibold text-slate-900"><i class="fa-solid fa-envelope text-[#168cff]" aria-hidden="true"></i> {{ $email ?: 'Not provided' }}</dd>
        </div>
        <div class="rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium text-slate-500">Total orders</dt>
            <dd class="mt-1 text-lg font-bold text-slate-900">{{ $orderTotal }}</dd>
        </div>
        <div class="rounded-lg bg-slate-50 p-3">
            <dt class="text-xs font-medium text-slate-500">Total spent</dt>
            <dd class="mt-1 text-lg font-bold text-slate-900">₱{{ $priceTotal }}</dd>
        </div>
    </dl>
</x-modal>

