@props(['title' => 'I Laba U | Customer portal', 'customer', 'active' => 'home'])

<x-layout :title="$title" :navigation="false" :full-width="true">
    <x-customer-nav :customer="$customer" />

    <div class="min-h-screen bg-[#fff9fc] text-[#54263f] lg:pl-[19rem]">
        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-8 sm:py-10 lg:pr-8">
            {{ $slot }}
        </div>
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
