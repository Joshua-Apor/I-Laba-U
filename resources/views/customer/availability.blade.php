@if ($customer !== null)
    <x-customer.shell title="I Laba U | Check laundry availability" :customer="$customer" active="availability">
        <x-customer.availability-content
            :availability="$availability"
            :date="$date"
            :drop-off-time="$dropOffTime"
            :pickup-time="$pickupTime"
            :weight="$weight"
            :last-drop-off-time="$lastDropOffTime"
            :can-check-date="$canCheckDate" />
    </x-customer.shell>
@else
    <x-layout title="I Laba U | Check laundry availability" :navigation="false" :full-width="true">
        <div class="min-h-screen bg-[#fff9fc] text-[#54263f]">
            <header class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-5 sm:px-8">
                <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="I Laba U home">
                    <img src="{{ asset('images/logo.png') }}" alt="" width="48" height="48" class="size-12 rounded-xl object-cover shadow-sm ring-1 ring-[#54263f]/10">
                    <span>
                        <span class="block text-lg font-extrabold tracking-tight">I Laba U</span>
                        <span class="mt-0.5 block text-xs font-medium text-[#94677e]">Laundry made easy</span>
                    </span>
                </a>
                <nav class="flex items-center gap-2" aria-label="Customer links">
                    <a href="{{ route('customer.login') }}" class="rounded-full border border-[#e8cbd9] bg-white px-3 py-2 text-xs font-bold text-[#642d4b] transition hover:border-[#d32679] hover:text-[#d32679] sm:px-4">Customer sign in</a>
                    <a href="{{ route('home') }}" class="hidden rounded-full px-3 py-2 text-xs font-bold text-[#805c70] transition hover:text-[#d32679] sm:inline-flex">Back to home</a>
                </nav>
            </header>

            <main class="mx-auto max-w-6xl px-5 pb-12 pt-4 sm:px-8 md:pt-10">
                <x-customer.availability-content
                    :availability="$availability"
                    :date="$date"
                    :drop-off-time="$dropOffTime"
                    :pickup-time="$pickupTime"
                    :weight="$weight"
                    :last-drop-off-time="$lastDropOffTime"
                    :can-check-date="$canCheckDate" />
            </main>
        </div>
    </x-layout>
@endif
