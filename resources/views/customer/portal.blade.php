<x-layout title="I Laba U | Customer portal" :navigation="false" :full-width="true">
    <div class="min-h-screen bg-[#fff9fc] text-[#54263f]">
        <header class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-12">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="I Laba U home"><img src="{{ asset('images/logo.png') }}" alt="" class="size-12 rounded-xl object-cover shadow-sm ring-1 ring-[#54263f]/10 sm:size-14"><span><span class="block text-lg font-extrabold tracking-tight sm:text-xl">I Laba U</span><span class="mt-0.5 block text-xs font-medium text-[#94677e] sm:text-sm">Customer portal</span></span></a>
            <button type="button" data-modal-trigger data-modal-target="logout-confirmation" class="rounded-full border border-[#e8cbd9] bg-white px-4 py-2.5 text-xs font-bold text-[#642d4b] shadow-sm transition hover:border-[#d32679] hover:text-[#d32679]">Sign out <span aria-hidden="true">&rarr;</span></button>
        </header>
        <main class="mx-auto flex min-h-[70vh] max-w-7xl items-center px-5 py-12 sm:px-8 lg:px-12">
            <section class="mx-auto w-full max-w-2xl rounded-[2rem] border border-[#f1e2e9] bg-white p-8 text-center shadow-[0_28px_80px_-30px_rgba(93,38,66,.22)] sm:p-12">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#fff0f7] text-2xl text-[#d92d7d]"><i class="fa-solid fa-sparkles" aria-hidden="true"></i></span>
                <p class="mt-6 text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer portal</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl">You’re signed in, {{ $customer->name }}.</h1>
                <p class="mx-auto mt-4 max-w-lg text-sm leading-6 text-[#805c70]">Your customer portal is being prepared. This temporary page confirms your account is ready; order tracking will appear here in a future update.</p>
                <a href="{{ route('home') }}" class="mt-7 inline-flex items-center gap-2 rounded-full bg-[#d92d7d] px-5 py-3 text-sm font-bold text-white transition hover:bg-[#bd2169]">Back to home <span aria-hidden="true">&rarr;</span></a>
            </section>
        </main>
    </div>
</x-layout>
