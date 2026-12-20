<x-layout title="I Laba U | Customer sign in" :navigation="false" :full-width="true">
    <div class="relative min-h-screen overflow-hidden bg-[#fff9fc] text-[#54263f]">
        <div class="pointer-events-none absolute -left-40 top-1/3 size-[26rem] rounded-full bg-[#f5cfe2]/60 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-32 -top-32 size-[30rem] rounded-full bg-[#f5cfe2]/40 blur-3xl" aria-hidden="true"></div>
        <header class="relative z-10 mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-12">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="I Laba U home"><img src="{{ asset('images/logo.png') }}" alt="" width="48" height="48" class="size-12 rounded-xl object-cover shadow-sm ring-1 ring-[#54263f]/10 sm:size-14"><span><span class="block text-lg font-extrabold tracking-tight sm:text-xl">I Laba U</span><span class="mt-0.5 block text-xs font-medium text-[#94677e] sm:text-sm">Laundry made easy</span></span></a>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <a href="{{ route('login') }}" class="rounded-full bg-[#d92d7d] px-2.5 py-2 text-[10px] font-bold text-white shadow-sm transition hover:bg-[#bd2169] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d92d7d] sm:px-4 sm:py-2.5 sm:text-xs">Staff sign in</a>
                <a href="{{ route('home') }}" class="rounded-full border border-[#e8cbd9] bg-white/80 px-2.5 py-2 text-[10px] font-bold text-[#642d4b] shadow-sm transition hover:border-[#d32679] hover:text-[#d32679] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d32679] sm:px-4 sm:py-2.5 sm:text-xs">Back to home <span aria-hidden="true">&rarr;</span></a>
            </div>
        </header>
        <main class="relative z-10 mx-auto grid min-h-[calc(100vh-9rem)] max-w-7xl items-center gap-10 px-5 pb-12 pt-6 sm:px-8 md:grid-cols-[1fr_.9fr] md:gap-12 md:py-12 lg:gap-20 lg:px-12">
            <section class="card-entry-animation max-w-xl py-4 md:py-10">
                <p class="inline-flex items-center gap-2 rounded-full border border-[#f0d7e3] bg-white/80 px-3.5 py-2 text-xs font-bold uppercase tracking-[.14em] text-[#a34772] shadow-sm"><span class="size-2 rounded-full bg-[#df3e8a]"></span> Customer portal</p>
                <h1 class="mt-6 max-w-xl text-[2.65rem] font-extrabold leading-[1.03] tracking-[-.055em] text-[#54263f] sm:text-5xl lg:text-[4rem]">Your laundry,<br class="hidden sm:block"> all in one place.</h1>
                <p class="mt-5 max-w-lg text-base leading-7 text-[#805c70] sm:text-lg sm:leading-8">Sign in to stay close to your laundry orders and keep track of what’s ready for pickup.</p>
                <div class="mt-8 grid max-w-lg gap-3 sm:grid-cols-2">
                    <div class="card-entry-animation flex items-center gap-3 rounded-2xl border border-[#f1e2e9] bg-white/75 p-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#fff0f7] text-[#d92d7d]"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i></span><span class="text-sm font-bold">Follow your orders</span></div>
                    <div class="card-entry-animation flex items-center gap-3 rounded-2xl border border-[#f1e2e9] bg-white/75 p-4"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#fff0f7] text-[#d92d7d]"><i class="fa-solid fa-bell" aria-hidden="true"></i></span><span class="text-sm font-bold">Pickup updates</span></div>
                </div>
                <p class="mt-8 text-xs font-medium text-[#9b7185]">Purok Narra, Tagum City <span class="mx-1.5">·</span> &copy; {{ now()->year }} I Laba U</p>
            </section>
            <section class="card-entry-animation mx-auto w-full max-w-[460px]">
                <div class="rounded-[2rem] border border-[#f1e2e9] bg-white/95 p-6 shadow-[0_28px_80px_-30px_rgba(93,38,66,.28)] backdrop-blur sm:p-8 lg:p-9">
                    <div class="mb-6"><p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer access</p><h2 class="mt-2 text-2xl font-extrabold tracking-[-.03em] sm:text-3xl">Welcome back</h2><p class="mt-1 text-sm text-[#94677e]">Sign in to view your laundry updates.</p></div>
                    <form method="POST" action="{{ route('customer.login.store') }}" hx-boost="false" class="space-y-4" autocomplete="off">
                        @csrf
                        <label class="block text-sm font-semibold" for="customer-email">Email or mobile number
                            <input id="customer-email" name="identifier" type="text" required autofocus value="{{ old('identifier') }}" autocomplete="username" placeholder="you@example.com or 09XX-XXX-XXXX" class="mt-1.5 block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-3 text-sm font-normal outline-none transition placeholder:text-[#b79baa] focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                        </label>
                        <label class="block text-sm font-semibold" for="customer-password">Password
                            <span class="relative mt-1.5 block"><input id="customer-password" type="password" name="password" required autocomplete="current-password" data-password-input class="block w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-3 pr-11 text-sm font-normal outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10"><button type="button" data-password-toggle aria-label="Show password" class="absolute inset-y-0 right-0 px-3 text-sm text-[#94677e] transition hover:text-[#d32679]"><i class="fa-solid fa-eye" aria-hidden="true"></i></button></span>
                        </label>
                        <button type="button" data-modal-trigger data-modal-target="forgot-password-modal" class="block w-full text-right text-xs font-semibold text-[#c12b72] transition hover:text-[#98205a]">Forgot password?</button>
                        @error('identifier')<p class="text-xs font-medium text-rose-600" role="alert">{{ $message }}</p>@enderror
                        <button type="submit" data-loading-button data-loading-message="Signing in..." class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-4 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-[#d92d7d]/20 transition hover:-translate-y-0.5 hover:bg-[#bd2169] focus:outline-none focus:ring-4 focus:ring-[#d92d7d]/15 disabled:cursor-not-allowed disabled:opacity-80"><span data-loading-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span><span data-loading-text>Sign in</span></button>
                    </form>
                    <p class="mt-5 border-t border-[#f2e5eb] pt-4 text-center text-sm text-[#805c70]">New to I Laba U? <a href="{{ route('customer.signup') }}" class="font-bold text-[#c12b72] hover:text-[#98205a]">Create an account</a></p>
                </div>
            </section>
        </main>
    </div>
    <x-auth.forgot-password-modal customer />
</x-layout>
