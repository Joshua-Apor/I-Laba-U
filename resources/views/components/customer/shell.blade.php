@props(['title' => 'I Laba U | Customer portal', 'customer', 'active' => 'home'])

<x-layout :title="$title" :navigation="false" :full-width="true">
    <div class="min-h-screen bg-[#fff9fc] text-[#54263f]">
        <header class="sticky top-0 z-30 border-b border-[#f1e2e9] bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-8">
                <a href="{{ route('customer.portal') }}" class="flex items-center gap-3" aria-label="I Laba U customer home">
                    <img src="{{ asset('images/logo.png') }}" alt="" class="size-10 rounded-xl object-cover shadow-sm ring-1 ring-[#54263f]/10 sm:size-11">
                    <span class="hidden sm:block"><span class="block text-lg font-extrabold leading-tight tracking-tight">I Laba U</span><span class="block text-xs font-medium text-[#94677e]">Customer portal</span></span>
                </a>
                <nav class="flex items-center gap-1 text-sm font-bold" aria-label="Customer navigation">
                    @foreach ([['home', 'Home', 'customer.portal', 'fa-house'], ['orders', 'Order History', 'customer.orders', 'fa-clock-rotate-left']] as [$key, $label, $routeName, $icon])
                        <a href="{{ route($routeName) }}" @if ($active === $key) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full px-3.5 py-2 transition sm:px-4 {{ $active === $key ? 'bg-[#fff0f7] text-[#d92d7d]' : 'text-[#805c70] hover:bg-[#fff0f7] hover:text-[#d92d7d]' }}"><i class="fa-solid {{ $icon }}" aria-hidden="true"></i><span class="{{ $key === 'orders' ? '' : 'hidden sm:inline' }}">{{ $label }}</span></a>
                    @endforeach
                </nav>
                <button type="button" data-modal-trigger data-modal-target="customer-logout-confirmation" class="rounded-full border border-[#e8cbd9] bg-white px-3.5 py-2 text-xs font-bold text-[#642d4b] shadow-sm transition hover:border-[#d32679] hover:text-[#d32679]">Sign out <span aria-hidden="true">&rarr;</span></button>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-8 sm:py-10">
            {{ $slot }}
        </main>
    </div>

    <x-modal id="customer-logout-confirmation" title="Sign out?">
        <p class="text-sm leading-6 text-slate-600">Are you sure you want to sign out of your account?</p>
        <form method="POST" action="{{ route('customer.logout') }}" class="mt-5 flex justify-end gap-2">
            @csrf
            <button type="button" data-modal-close class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Cancel</button>
            <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-700">Sign out</button>
        </form>
    </x-modal>
</x-layout>
