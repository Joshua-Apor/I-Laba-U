<x-layout title="I Laba U | Laundry made easy" :navigation="false" :full-width="true">
    <style>
        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
    <div class="min-h-screen overflow-hidden bg-[#fff9fc] text-[#54263f]">
        <header class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-12">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="I Laba U home">
                <img src="{{ asset('images/logo.png') }}" alt="" width="48" height="48" class="size-12 rounded-xl object-cover shadow-sm ring-1 ring-[#54263f]/10 sm:size-14">
                <span><span class="block text-lg font-extrabold tracking-tight sm:text-xl">I Laba U</span><span class="mt-0.5 block text-xs font-medium text-[#94677e] sm:text-sm">Laundry made easy</span></span>
            </a>
            <nav class="flex items-center gap-3 sm:gap-7" aria-label="Main navigation">
                <a href="#services" class="hidden text-sm font-semibold text-[#80546a] transition hover:text-[#d32679] sm:inline">Our services</a>
                <a href="#visit" class="hidden text-sm font-semibold text-[#80546a] transition hover:text-[#d32679] sm:inline">Find us</a>
                <div class="flex items-center gap-1.5 sm:gap-2">
                    <a href="{{ route('customer.login') }}" class="inline-flex items-center gap-1 rounded-full border border-[#e8cbd9] bg-white px-2.5 py-2 text-[10px] font-bold text-[#642d4b] shadow-sm transition hover:border-[#d32679] hover:text-[#d32679] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d32679] sm:px-5 sm:py-2.5 sm:text-sm">Customer sign in <span aria-hidden="true">&rarr;</span></a>
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1 rounded-full border border-[#e8cbd9] bg-white px-2.5 py-2 text-[10px] font-bold text-[#642d4b] shadow-sm transition hover:border-[#d32679] hover:text-[#d32679] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d32679] sm:px-5 sm:py-2.5 sm:text-sm">Staff sign in <span aria-hidden="true">&rarr;</span></a>
                </div>
            </nav>
        </header>
        <main>
            <section class="relative mx-auto grid min-h-[650px] max-w-7xl items-center gap-12 px-5 pb-20 pt-12 sm:px-8 md:grid-cols-[1.1fr_.9fr] md:gap-8 md:py-20 lg:min-h-[720px] lg:px-12">
                <div class="pointer-events-none absolute -right-36 top-10 size-[28rem] rounded-full bg-[#f5cfe2]/50 blur-3xl" aria-hidden="true"></div>
                <div class="relative z-10 max-w-2xl">
                    <p class="inline-flex items-center gap-2 rounded-full border border-[#f0d7e3] bg-white/80 px-3.5 py-2 text-xs font-bold uppercase tracking-[.14em] text-[#a34772] shadow-sm"><span class="size-2 rounded-full bg-[#df3e8a]"></span> Your neighborhood laundry</p>
                    <h1 class="mt-7 max-w-xl text-[2.8rem] font-extrabold leading-[1.02] tracking-[-.055em] text-[#54263f] sm:text-6xl lg:text-[4.5rem]">A fresh start,<br class="hidden sm:block"> one load at a time.</h1>
                    <p class="mt-6 max-w-lg text-base leading-7 text-[#805c70] sm:text-lg sm:leading-8">Leave laundry day to us. Drop off your clothes, get on with your day, and come back to a little more breathing room.</p>
                    <div class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm font-semibold text-[#80546a]"><span class="inline-flex items-center gap-2"><i class="fa-solid fa-location-dot text-[#d92d7d]" aria-hidden="true"></i> Purok Narra, Tagum City</span><span class="inline-flex items-center gap-2"><i class="fa-solid fa-heart text-[#d92d7d]" aria-hidden="true"></i> Care in every load</span></div>
                </div>
                <div class="relative z-10 mx-auto w-full max-w-[490px] py-8 md:py-0" aria-label="A simple three-step laundry service">
                    <div class="absolute inset-7 rotate-[-7deg] rounded-[2.5rem] bg-[#f5cfe2]" aria-hidden="true"></div>
                    <div class="relative rounded-[2rem] border border-white/80 bg-white/90 p-5 shadow-[0_28px_80px_-30px_rgba(93,38,66,.32)] backdrop-blur sm:p-7">
                        <div class="flex items-center justify-between border-b border-[#f2e5eb] pb-5"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#ba7594]">Laundry day, simplified</p><h2 class="mt-1 text-xl font-extrabold tracking-tight">Three easy steps</h2></div><span class="grid size-12 place-items-center rounded-2xl bg-[#fff0f7] text-xl text-[#d92d7d]"><i class="fa-solid fa-shirt" aria-hidden="true"></i></span></div>
                        <ol class="mt-5 space-y-3">
                            <li class="card-entry-animation flex items-center gap-4 rounded-2xl bg-[#fff9fc] p-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#fbe4ef] text-[#c62c72]"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i></span><span><span class="block text-sm font-bold">Bring it by</span><span class="mt-0.5 block text-xs text-[#936e80]">Drop off your laundry at our shop.</span></span><span class="ml-auto text-xs font-bold text-[#c68aa5]">01</span></li>
                            <li class="card-entry-animation flex items-center gap-4 rounded-2xl bg-[#fff9fc] p-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#fbe4ef] text-[#c62c72]"><i class="fa-solid fa-soap" aria-hidden="true"></i></span><span><span class="block text-sm font-bold">We take care of it</span><span class="mt-0.5 block text-xs text-[#936e80]">Our team gets your clothes fresh.</span></span><span class="ml-auto text-xs font-bold text-[#c68aa5]">02</span></li>
                            <li class="card-entry-animation flex items-center gap-4 rounded-2xl bg-[#fff9fc] p-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#fbe4ef] text-[#c62c72]"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i></span><span><span class="block text-sm font-bold">Pick up, feel good</span><span class="mt-0.5 block text-xs text-[#936e80]">Collect your clean, folded laundry.</span></span><span class="ml-auto text-xs font-bold text-[#c68aa5]">03</span></li>
                        </ol>
                        <div class="mt-5 flex items-center gap-3 rounded-2xl bg-[#6a2e4d] px-4 py-3.5 text-white"><span class="grid size-9 place-items-center rounded-full bg-white/15"><i class="fa-solid fa-sparkles" aria-hidden="true"></i></span><p class="text-sm font-semibold">One less thing on your to-do list.</p></div>
                    </div>
                    <div class="absolute -right-3 -top-2 grid size-16 place-items-center rounded-full border-4 border-[#fff9fc] bg-[#f4b8d4] text-2xl text-[#8e315d] shadow-lg sm:-right-5 sm:top-5" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                </div>
            </section>
            <section id="services" class="scroll-mt-6 border-y border-[#f0dce6] bg-white/70">
                <div class="mx-auto max-w-7xl px-5 py-14 sm:px-8 md:py-16 lg:px-12">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Our services</p>
                        <h2 class="mt-3 text-3xl font-extrabold leading-tight tracking-[-.04em] sm:text-4xl">Find the laundry service that fits your day.</h2>
                        <p class="mt-3 text-sm leading-6 text-[#805c70]">Explore the services available at I Laba U.</p>
                    </div>
                    <div class="mt-8 grid grid-cols-3 gap-2 sm:gap-4">
                        @forelse ($services as $service)
                            @php
                                $serviceIcon = match (strtolower($service->service_name)) {
                                    'drop off' => 'fa-basket-shopping',
                                    'self service' => 'fa-shirt',
                                    'dry' => 'fa-wind',
                                    default => 'fa-sparkles',
                                };
                            @endphp
                            <article class="min-w-0 rounded-2xl border border-[#f1e2e9] bg-[#fff9fc] p-[clamp(0.375rem,6.5cqw,1.25rem)] shadow-sm" style="container-type:inline-size">
                                <span class="grid size-[clamp(1.5rem,12cqw,2.75rem)] place-items-center rounded-xl bg-white text-[clamp(0.75rem,6cqw,1.125rem)] text-[#d92d7d] shadow-sm"><i class="fa-solid {{ $serviceIcon }}" aria-hidden="true"></i></span>
                                <h3 class="mt-[clamp(0.375rem,4cqw,1rem)] min-w-0 overflow-hidden text-ellipsis whitespace-nowrap text-[clamp(0.5rem,12cqw,1.125rem)] font-bold">{{ $service->service_name }}</h3>
                                @if ($service->description)
                                    <p class="mt-1 overflow-hidden text-ellipsis whitespace-nowrap text-[clamp(0.5rem,7cqw,0.875rem)] leading-tight text-[#805c70]">{{ $service->description }}</p>
                                @endif
                                <p class="mt-[clamp(0.5rem,5cqw,1rem)] whitespace-nowrap text-[clamp(0.5rem,9cqw,1.25rem)] font-extrabold text-[#6a2e4d]">₱{{ number_format((float) $service->base_price, 2) }} <span class="text-[clamp(0.5rem,7cqw,0.875rem)] font-semibold text-[#94677e]">{{ $service->price_unit }}</span></p>
                                @if (strtolower($service->service_name) === 'drop off')
                                    <p class="mt-1 whitespace-nowrap text-[clamp(0.5rem,6cqw,0.75rem)] leading-tight font-semibold text-[#a34772]">Up to 5 kg: ₱175</p>
                                @endif
                                <p class="mt-[clamp(0.375rem,4cqw,0.75rem)] min-w-0 overflow-hidden text-ellipsis whitespace-nowrap text-[clamp(0.5rem,6cqw,0.75rem)] leading-tight font-semibold text-[#a34772]">{{ $service->available_for === 'All' ? 'All service types' : $service->available_for }}</p>
                            </article>
                        @empty
                            <p class="rounded-2xl border border-[#f1e2e9] bg-[#fff9fc] p-5 text-sm text-[#805c70]">Please contact us for our current laundry services.</p>
                        @endforelse
                    </div>
                </div>
            </section>
            <section id="visit" class="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-12 sm:px-8 md:flex-row md:items-center md:justify-between md:py-14 lg:px-12"><div><p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Come say hello</p><h2 class="mt-2 text-2xl font-extrabold tracking-tight">Find us in Tagum City</h2><p class="mt-1 text-sm text-[#805c70]">Behind of Robinsons Mall, Purok Narra, Visayan Village, Tagum, 8100 Davao del Norte</p></div></section>
        </main>
        <footer class="border-t border-[#f0dce6] bg-white/60"><div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-5 text-xs text-[#9b7185] sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-12"><span>&copy; {{ now()->year }} I Laba U</span><span>Made with care in Tagum City</span></div></footer>
    </div>
</x-layout>






