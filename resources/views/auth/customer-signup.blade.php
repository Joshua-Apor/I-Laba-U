<x-layout title="I Laba U | Create customer account" :navigation="false" :full-width="true">
    <div class="relative min-h-screen overflow-hidden bg-[#fff9fc] text-[#54263f]">
        <div class="pointer-events-none absolute -left-40 top-1/3 size-[26rem] rounded-full bg-[#f5cfe2]/60 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-32 -top-32 size-[30rem] rounded-full bg-[#f5cfe2]/40 blur-3xl" aria-hidden="true"></div>
        <header class="relative z-10 mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-12">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="I Laba U home"><img src="{{ asset('images/logo.png') }}" alt="" width="48" height="48" class="size-12 rounded-xl object-cover shadow-sm ring-1 ring-[#54263f]/10 sm:size-14"><span><span class="block text-lg font-extrabold tracking-tight sm:text-xl">I Laba U</span><span class="mt-0.5 block text-xs font-medium text-[#94677e] sm:text-sm">Laundry made easy</span></span></a>
            <a href="{{ route('customer.login') }}" class="rounded-full border border-[#e8cbd9] bg-white/80 px-3 py-2 text-xs font-bold text-[#642d4b] shadow-sm transition hover:border-[#d32679] hover:text-[#d32679] sm:px-4">Back to sign in <span aria-hidden="true">&rarr;</span></a>
        </header>
        <main class="relative z-10 mx-auto grid min-h-[calc(100vh-9rem)] max-w-7xl items-center gap-10 px-5 pb-12 pt-6 sm:px-8 md:grid-cols-[1fr_.9fr] md:gap-12 md:py-12 lg:gap-20 lg:px-12">
            <section class="card-entry-animation max-w-xl py-4 md:py-10">
                <p class="inline-flex items-center gap-2 rounded-full border border-[#f0d7e3] bg-white/80 px-3.5 py-2 text-xs font-bold uppercase tracking-[.14em] text-[#a34772] shadow-sm"><span class="size-2 rounded-full bg-[#df3e8a]"></span> Customer portal</p>
                <h1 class="mt-6 max-w-xl text-[2.65rem] font-extrabold leading-[1.03] tracking-[-.055em] text-[#54263f] sm:text-5xl lg:text-[4rem]">A little more<br class="hidden sm:block"> time for you.</h1>
                <p class="mt-5 max-w-lg text-base leading-7 text-[#805c70] sm:text-lg sm:leading-8">Create an account to keep your laundry details together. If you already visit the shop, enter the same name and mobile number on your customer record.</p>
            </section>
            <section class="card-entry-animation mx-auto w-full max-w-[500px]">
                <div class="rounded-[2rem] border border-[#f1e2e9] bg-white/95 p-6 shadow-[0_28px_80px_-30px_rgba(93,38,66,.28)] backdrop-blur sm:p-8">
                    <div class="mb-6"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Create account</p><h2 class="mt-2 text-2xl font-extrabold tracking-[-.03em] sm:text-3xl">Join I Laba U</h2><p class="mt-1 text-sm text-[#94677e]">Your name, mobile, and email help us match your customer record.</p></div>
                    <form method="POST" action="{{ route('customer.signup.store') }}" hx-boost="false" class="space-y-3.5" autocomplete="on">
                        @csrf
                        <label class="block text-sm font-semibold" for="customer-name">Name
                            <input id="customer-name" name="name" required maxlength="255" value="{{ old('name') }}" autocomplete="name" class="mt-1.5 block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm font-normal outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                            @error('name')<span class="mt-1 block text-xs font-medium text-rose-600" role="alert">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold" for="customer-contact">Mobile number
                            <input id="customer-contact" name="contact_number" type="tel" required maxlength="20" value="{{ old('contact_number') }}" autocomplete="tel" placeholder="09XX-XXX-XXXX" class="mt-1.5 block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm font-normal outline-none transition placeholder:text-[#b79baa] focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                            @error('contact_number')<span class="mt-1 block text-xs font-medium text-rose-600" role="alert">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold" for="customer-signup-email">Email address
                            <input id="customer-signup-email" name="email" type="email" required maxlength="255" value="{{ old('email') }}" autocomplete="email" class="mt-1.5 block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm font-normal outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                            @error('email')<span class="mt-1 block text-xs font-medium text-rose-600" role="alert">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold" for="customer-signup-password">Password
                            <span class="relative mt-1.5 block"><input id="customer-signup-password" name="password" type="password" required minlength="8" autocomplete="new-password" data-password-input class="block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 pr-11 text-sm font-normal outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10"><button type="button" data-password-toggle aria-label="Show password" class="absolute inset-y-0 right-0 px-3 text-sm text-[#94677e] transition hover:text-[#d32679]"><i class="fa-solid fa-eye" aria-hidden="true"></i></button></span>
                            @error('password')<span class="mt-1 block text-xs font-medium text-rose-600" role="alert">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold" for="customer-signup-confirmation">Confirm password
                            <input id="customer-signup-confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="mt-1.5 block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm font-normal outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                        </label>
                        <button type="submit" data-loading-button data-loading-message="Creating account..." class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-4 py-3 text-sm font-extrabold text-white shadow-lg shadow-[#d92d7d]/20 transition hover:-translate-y-0.5 hover:bg-[#bd2169] disabled:cursor-not-allowed disabled:opacity-80"><span data-loading-spinner class="hidden size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span><span data-loading-text>Create account</span></button>
                    </form>
                </div>
            </section>
        </main>
    </div>
</x-layout>
