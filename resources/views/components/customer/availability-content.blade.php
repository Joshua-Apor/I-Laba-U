@props(['availability', 'date', 'dropOffTime', 'pickupTime', 'weight', 'lastDropOffTime', 'canCheckDate'])

@php
    $statusContent = match ($availability['status'] ?? null) {
        'on_track' => [
            'label' => 'On track',
            'tone' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'message' => 'The current estimate fits your requested pickup time.',
        ],
        'busy' => [
            'label' => 'Busy, but on track',
            'tone' => 'border-amber-200 bg-amber-50 text-amber-800',
            'message' => 'All washers are expected to be in use at drop-off, but the estimate still fits your requested pickup time.',
        ],
        'future' => [
            'label' => 'Future estimate',
            'tone' => 'border-sky-200 bg-sky-50 text-sky-800',
            'message' => 'This estimate assumes no additional walk-ins before your visit. Check again on the day for a better crowd estimate.',
        ],
        'unlikely' => [
            'label' => 'Unlikely to be ready by then',
            'tone' => 'border-rose-200 bg-rose-50 text-rose-800',
            'message' => 'The estimated ready time is later than the pickup time you requested.',
        ],
        default => null,
    };
@endphp

<div class="space-y-6">
    <header class="card-entry-animation">
        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer portal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">Check laundry availability</h1>
        <p class="mt-2 max-w-xl text-sm leading-6 text-[#805c70]">Check whether the current washer workload is likely to meet your planned drop-off and pickup times.</p>
    </header>

    <section class="card-entry-animation rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="availability-form-title">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 id="availability-form-title" class="text-lg font-extrabold">Plan your visit</h2>
                <p class="mt-1 text-sm text-[#805c70]">Each washer load takes about one hour. Drop-offs are limited to 10 kg.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs font-semibold text-[#805c70]">
                <span class="rounded-full bg-[#fff0f7] px-3 py-1.5">Open 7:00 AM–7:00 PM</span>
                <span class="rounded-full bg-[#fff0f7] px-3 py-1.5">8 washers</span>
            </div>
        </div>

        @if (! $canCheckDate)
            <p class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm leading-5 text-amber-800" role="status">Today’s last drop-off time was 6:00 PM. Choose a future date to check an estimate, or come back tomorrow for the live workload.</p>
        @endif

        <form method="GET" action="{{ route('customer.availability') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="availability-date" class="mb-1 block text-xs font-semibold text-slate-700">Visit date</label>
                <input id="availability-date" type="date" name="date" min="{{ now()->toDateString() }}" required value="{{ $date }}" class="w-full rounded-xl border border-[#ead5df] px-3.5 py-2.5 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                @error('date')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="availability-weight" class="mb-1 block text-xs font-semibold text-slate-700">Drop-off weight (maximum 10 kg)</label>
                <input id="availability-weight" type="number" name="weight" min="0.1" max="10" step="0.1" required value="{{ $weight }}" placeholder="For example, 6.5" class="w-full rounded-xl border border-[#ead5df] px-3.5 py-2.5 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                @error('weight')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="availability-dropoff" class="mb-1 block text-xs font-semibold text-slate-700">Planned drop-off</label>
                <input id="availability-dropoff" type="time" name="dropoff_time" min="07:00" max="{{ $lastDropOffTime }}" step="900" required value="{{ $dropOffTime }}" class="w-full rounded-xl border border-[#ead5df] px-3.5 py-2.5 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                @error('dropoff_time')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="availability-pickup" class="mb-1 block text-xs font-semibold text-slate-700">Desired pickup</label>
                <input id="availability-pickup" type="time" name="pickup_time" min="07:00" max="19:00" required value="{{ $pickupTime }}" class="w-full rounded-xl border border-[#ead5df] px-3.5 py-2.5 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-pink-100">
                @error('pickup_time')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" @disabled(! $canCheckDate) class="flex items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-4 py-3 text-sm font-extrabold text-white shadow-sm transition hover:bg-[#bd2169] disabled:cursor-not-allowed disabled:opacity-60 lg:col-span-4">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                Check availability
            </button>
        </form>

        @if ($availability !== null && $statusContent !== null)
            <div class="mt-5 rounded-2xl border p-4 {{ $statusContent['tone'] }}" role="status" aria-live="polite">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide opacity-75">Availability estimate</p>
                        <h3 class="mt-1 text-lg font-extrabold">{{ $statusContent['label'] }}</h3>
                    </div>
                    <span class="rounded-full bg-white/70 px-3 py-1 text-xs font-bold">{{ $availability['available_machines'] }} of {{ \App\Services\OrderEstimateService::WASHING_MACHINE_COUNT }} washers free at drop-off</span>
                </div>
                <p class="mt-2 text-sm leading-5">{{ $statusContent['message'] }}</p>
                <p class="mt-1 text-xs">Visit date: {{ \Illuminate\Support\Carbon::parse($date)->format('M j, Y') }}</p>
                <p class="mt-4 border-t border-current/10 pt-3 text-sm">Estimated ready time: <strong>{{ $availability['end']->format('g:i A') }}</strong></p>
                @if ($availability['start']->gt(\Illuminate\Support\Carbon::parse($date)->setTimeFromTimeString($dropOffTime)))
                    <p class="mt-1 text-xs">Estimated washer start: {{ $availability['start']->format('g:i A') }}</p>
                @endif
                <p class="mt-3 text-[11px] leading-4 opacity-80">Checked {{ now()->format('g:i A') }}. This estimate is not a booking and may change as walk-ins arrive.</p>
            </div>
        @endif
    </section>

    <p class="text-xs leading-5 text-[#94677e]">This is an estimate, not a reservation. Walk-ins can change the workload before you arrive.</p>
</div>
