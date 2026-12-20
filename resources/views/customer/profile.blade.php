<x-customer.shell title="I Laba U | My profile" :customer="$customer" active="profile">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer portal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">My profile</h1>
        <p class="mt-2 max-w-xl text-sm leading-6 text-[#805c70]">Keep your contact details up to date and manage your password.</p>
    </div>

    <div class="mt-6 space-y-5">
        <section class="card-entry-animation flex items-center gap-4 rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            <span class="grid size-16 shrink-0 place-items-center rounded-full bg-pink-100 text-xl font-bold text-[#bd2169] ring-4 ring-pink-50">{{ strtoupper(mb_substr(preg_replace('/\s+/u', '', $customer->name), 0, 2)) }}</span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="truncate text-xl font-extrabold">{{ $customer->name }}</h2>
                    <span class="rounded-full bg-pink-50 px-2.5 py-1 text-xs font-bold text-[#bd2169] ring-1 ring-inset ring-pink-200">Customer</span>
                </div>
                <p class="mt-1 text-sm text-[#94677e]">{{ $customer->email ?? $customer->contact_number }}</p>
            </div>
        </section>

        <form method="POST" action="{{ route('customer.profile.update') }}" class="card-entry-animation space-y-4 rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @method('PATCH')
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-pink-50 text-[#d92d7d]"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span>
                <div><h2 class="font-bold">Account details</h2><p class="mt-1 text-xs text-[#94677e]">Your name and mobile number help the shop find your orders.</p></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="profile-name" class="mb-1 flex items-center gap-2 text-xs font-semibold text-[#54263f]"><i class="fa-solid fa-user text-[#b690a3]" aria-hidden="true"></i>Full name</label>
                <input id="profile-name" name="name" type="text" value="{{ old('name', $customer->name) }}" required maxlength="255" autocomplete="name" placeholder="" class="w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm outline-none transition placeholder:text-[#b79baa] focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                @error('name')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-phone" class="mb-1 flex items-center gap-2 text-xs font-semibold text-[#54263f]"><i class="fa-solid fa-phone text-[#b690a3]" aria-hidden="true"></i>Mobile number</label>
                <input id="profile-phone" name="contact_number" type="tel" value="{{ old('contact_number', $customer->contact_number) }}" required maxlength="255" autocomplete="tel" placeholder="09XX-XXX-XXXX" class="w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm outline-none transition placeholder:text-[#b79baa] focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                @error('contact_number')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
            <div>
                <label for="profile-email" class="mb-1 flex items-center gap-2 text-xs font-semibold text-[#54263f]"><i class="fa-solid fa-envelope text-[#b690a3]" aria-hidden="true"></i>Email address</label>
                <input id="profile-email" name="email" type="email" value="{{ old('email', $customer->email) }}"  maxlength="255" autocomplete="email" placeholder="you@example.com" class="w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 text-sm outline-none transition placeholder:text-[#b79baa] focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                @error('email')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" data-loading-button data-loading-message="Saving..." class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-6 text-sm font-bold text-white shadow-sm transition hover:bg-[#bd2169] disabled:cursor-not-allowed disabled:opacity-70">
                    <span data-loading-spinner class="hidden size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                    <span data-loading-text><i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i>Save changes</span>
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('customer.profile.password') }}" class="card-entry-animation space-y-4 rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @method('PUT')
            <div class="flex items-start gap-3">
                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-pink-50 text-[#d92d7d]"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
                <div><h2 class="font-bold">Change password</h2><p class="mt-1 text-xs text-[#94677e]">New passwords need at least 8 characters.</p></div>
            </div>

            @if ($usingDefaultPassword)
                <p class="flex items-start gap-2 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800" role="note"><i class="fa-solid fa-triangle-exclamation mt-0.5" aria-hidden="true"></i><span>You are still using the password the shop gave you. Please choose your own to keep your account safe.</span></p>
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
            <div>
                <label for="profile-current-password" class="mb-1 flex items-center gap-2 text-xs font-semibold text-[#54263f]"><i class="fa-solid fa-lock text-[#b690a3]" aria-hidden="true"></i>Current password</label>
                <span class="relative block">
                    <input id="profile-current-password" name="current_password" type="password" required data-password-input autocomplete="current-password" class="w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 pr-11 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                    <button type="button" data-password-toggle aria-label="Show password" class="absolute inset-y-0 right-0 px-3 text-sm text-[#94677e] transition hover:text-[#d92d7d]"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </span>
                @error('current_password')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            </div>
            <div>
                <label for="profile-password" class="mb-1 flex items-center gap-2 text-xs font-semibold text-[#54263f]"><i class="fa-solid fa-key text-[#b690a3]" aria-hidden="true"></i>New password</label>
                <span class="relative block">
                    <input id="profile-password" name="password" type="password" required data-password-input autocomplete="new-password" class="w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 pr-11 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                    <button type="button" data-password-toggle aria-label="Show password" class="absolute inset-y-0 right-0 px-3 text-sm text-[#94677e] transition hover:text-[#d92d7d]"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </span>
                @error('password')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="profile-password-confirmation" class="mb-1 flex items-center gap-2 text-xs font-semibold text-[#54263f]"><i class="fa-solid fa-key text-[#b690a3]" aria-hidden="true"></i>Confirm new password</label>
                <span class="relative block">
                    <input id="profile-password-confirmation" name="password_confirmation" type="password" required data-password-input autocomplete="new-password" class="w-full rounded-xl border border-[#ead5df] bg-white px-3.5 py-2.5 pr-11 text-sm outline-none transition focus:border-[#d92d7d] focus:ring-4 focus:ring-[#d92d7d]/10">
                    <button type="button" data-password-toggle aria-label="Show password" class="absolute inset-y-0 right-0 px-3 text-sm text-[#94677e] transition hover:text-[#d92d7d]"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </span>
                @error('password_confirmation')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
            </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" data-loading-button data-loading-message="Updating..." class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-6 text-sm font-bold text-white shadow-sm transition hover:bg-[#bd2169] disabled:cursor-not-allowed disabled:opacity-70">
                    <span data-loading-spinner class="hidden size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                    <span data-loading-text>Update password</span>
                </button>
            </div>
        </form>
    </div>
</x-customer.shell>
