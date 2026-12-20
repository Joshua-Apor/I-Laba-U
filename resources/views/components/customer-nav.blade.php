@props(['customer'])

@php
    $items = [
        ['label' => 'Home', 'route' => 'customer.portal', 'icon' => 'fa-house', 'pattern' => 'customer.portal'],
        ['label' => 'Order History', 'route' => 'customer.orders', 'icon' => 'fa-clock-rotate-left', 'pattern' => 'customer.orders*'],
        ['label' => 'Check Availability', 'route' => 'customer.availability', 'icon' => 'fa-clock', 'pattern' => 'customer.availability'],
    ];
    $initials = strtoupper(mb_substr(preg_replace('/\s+/u', '', $customer->name), 0, 2));
@endphp

<header class="border-b border-pink-200 bg-pink-100 text-[#5d2943] shadow-sm
    lg:fixed lg:inset-y-4 lg:left-4 lg:z-40 lg:flex lg:w-[17rem]
    lg:flex-col lg:rounded-3xl lg:border lg:shadow-xl">

    <div class="mx-auto max-w-[1536px] px-4
        lg:flex lg:h-full lg:w-full lg:max-w-none lg:flex-col lg:px-4 lg:py-6">

        {{-- DESKTOP BRAND AND NAVIGATION --}}
        <div class="hidden min-h-14 items-center justify-between gap-3
            lg:flex lg:min-h-0 lg:flex-1 lg:flex-col lg:items-stretch
            lg:justify-start lg:gap-8">

            <a href="{{ route('customer.portal') }}"
                class="flex min-w-0 shrink-0 items-center gap-3 rounded-2xl px-2 py-3 transition hover:bg-white/60">
                <img src="{{ asset('images/logo.png') }}" alt="Laba U logo" width="48" height="48" class="size-12 shrink-0 rounded-xl object-cover shadow-sm">
                <span class="min-w-0 leading-tight">
                    <span class="block text-base font-extrabold tracking-tight">I Laba U</span>
                    <span class="mt-1 block text-xs font-medium text-[#7b4860]">Customer Portal</span>
                </span>
            </a>

            <nav class="flex flex-col gap-2 text-sm" aria-label="Customer navigation">
                <p class="mb-1 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-[#a16a83]">Main Menu</p>

                @foreach ($items as $item)
                    @php $isActive = request()->routeIs($item['pattern']); @endphp
                    <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                        @class([
                            'flex items-center gap-3 rounded-xl px-3.5 py-3 font-semibold transition-all duration-200',
                            'bg-[#d92d7d] text-white shadow-md shadow-pink-200' => $isActive,
                            'text-[#5d2943] hover:bg-pink-100 hover:text-[#d92d7d]' => ! $isActive,
                        ])>
                        <i class="fa-solid {{ $item['icon'] }} w-5 text-center text-base" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                        @if ($isActive)
                            <i class="fa-solid fa-chevron-right ml-auto text-xs" aria-hidden="true"></i>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        {{-- DESKTOP PROFILE AND SIGN OUT --}}
        <div class="hidden border-t border-pink-200 pt-4 lg:block">
            <a href="{{ route('customer.profile') }}" class="mb-4 flex items-center gap-3 rounded-xl p-2 transition hover:bg-white/70">
                <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-full border-2 border-white bg-[#d92d7d] text-sm font-bold text-white shadow-sm">
                    @if ($customer->profile_picture_path)
                        <img src="{{ asset('storage/'.$customer->profile_picture_path) }}" alt="" class="size-full object-cover">
                    @else
                        {{ $initials }}
                    @endif
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-bold text-[#5d2943]">{{ $customer->name }}</span>
                    <span class="mt-0.5 block text-xs text-[#9a6a80]">Customer Account</span>
                </span>
                <i class="fa-solid fa-chevron-right text-xs text-[#a16a83]" aria-hidden="true"></i>
            </a>

            <button type="button" data-modal-trigger data-modal-target="customer-logout-confirmation"
                class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#d92d7d] bg-[#d92d7d] px-4 py-3 text-sm font-bold text-white shadow-md transition duration-200 hover:bg-[#bd2169]">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Sign Out</span>
            </button>
        </div>

        {{-- MOBILE MENU --}}
        <details data-mobile-sidebar class="group lg:hidden">
            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 py-2 text-sm font-semibold text-[#5d2943] [&::-webkit-details-marker]:hidden">
                <span class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl border border-pink-200 bg-white text-[#d92d7d] shadow-sm"><i class="fa-solid fa-bars text-base" aria-hidden="true"></i></span>
                    <span>Menu</span>
                </span>
                <span class="ml-auto flex items-center gap-2">
                    <span class="text-sm font-extrabold">I Laba U</span>
                    <img src="{{ asset('images/logo.png') }}" alt="Laba U logo" width="40" height="40" class="size-10 rounded-xl object-cover shadow-sm">
                </span>
            </summary>

            <div class="invisible fixed inset-0 z-[80] group-open:visible lg:hidden">
                <button type="button" data-mobile-sidebar-close aria-label="Close menu" class="absolute inset-0 bg-slate-950/50 opacity-0 transition-opacity duration-200 group-open:opacity-100"></button>

                <nav class="absolute inset-y-0 left-0 z-10 flex w-72 max-w-[85vw] -translate-x-full flex-col gap-2 overflow-y-auto border-r border-pink-200 bg-pink-100 p-4 pt-6 text-[15px] text-[#5d2943] shadow-2xl transition-transform duration-200 group-open:translate-x-0" aria-label="Customer navigation">
                    <div class="mb-4 flex items-center gap-3 border-b border-pink-200 pb-5">
                        <a href="{{ route('customer.portal') }}" class="flex min-w-0 items-center gap-3">
                            <img src="{{ asset('images/logo.png') }}" alt="Laba U logo" width="48" height="48" class="size-12 shrink-0 rounded-xl object-cover shadow-sm">
                            <span class="min-w-0">
                                <span class="block text-base font-extrabold">I Laba U</span>
                                <span class="mt-1 block text-xs text-[#7b4860]">Customer Portal</span>
                            </span>
                        </a>
                    </div>

                    <p class="mb-1 px-3 text-[10px] font-bold uppercase tracking-[0.18em] text-[#a16a83]">Main Menu</p>

                    @foreach ($items as $item)
                        @php $isActive = request()->routeIs($item['pattern']); @endphp
                        <a href="{{ route($item['route']) }}" @if ($isActive) aria-current="page" @endif
                            @class([
                                'flex items-center gap-3 rounded-xl px-3.5 py-3 font-semibold transition-all duration-200',
                                'bg-[#d92d7d] text-white shadow-md' => $isActive,
                                'text-[#5d2943] hover:bg-pink-100 hover:text-[#d92d7d]' => ! $isActive,
                            ])>
                            <i class="fa-solid {{ $item['icon'] }} w-5 text-center" aria-hidden="true"></i>
                            {{ $item['label'] }}
                        </a>
                    @endforeach

                    <div class="mt-auto border-t border-pink-200 pt-4">
                        <a href="{{ route('customer.profile') }}" class="mb-4 flex items-center gap-3 rounded-xl p-2 transition hover:bg-white/70">
                            <span class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-full border-2 border-white bg-[#d92d7d] text-sm font-bold text-white shadow-sm">
                                @if ($customer->profile_picture_path)
                                    <img src="{{ asset('storage/'.$customer->profile_picture_path) }}" alt="" class="size-full object-cover">
                                @else
                                    {{ $initials }}
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-bold text-[#5d2943]">{{ $customer->name }}</span>
                                <span class="mt-0.5 block text-xs text-[#9a6a80]">Customer Account</span>
                            </span>
                            <i class="fa-solid fa-chevron-right text-xs text-[#a16a83]" aria-hidden="true"></i>
                        </a>
                        <button type="button" data-modal-trigger data-modal-target="customer-logout-confirmation"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#d92d7d] bg-[#d92d7d] px-4 py-3 text-sm font-bold text-white shadow-md transition duration-200 hover:bg-[#bd2169]">
                            <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                            <span>Sign Out</span>
                        </button>
                    </div>
                </nav>
            </div>
        </details>
    </div>
</header>
