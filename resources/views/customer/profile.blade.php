<x-customer.shell title="I Laba U | My profile" :customer="$customer" active="profile">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.16em] text-[#c14c7f]">Customer portal</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">My profile</h1>
        <p class="mt-2 max-w-xl text-sm leading-6 text-[#805c70]">Keep your contact details up to date and manage your password.</p>
    </div>

    <div class="mt-6 space-y-5">
        <section class="card-entry-animation flex items-center gap-4 rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            <span class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-full bg-pink-100 text-xl font-bold text-[#bd2169] ring-4 ring-pink-50">
                @if ($customer->profile_picture_path)
                    <img src="{{ asset('storage/'.$customer->profile_picture_path) }}" alt="{{ $customer->name }} profile picture" class="size-full object-cover">
                @else
                    {{ strtoupper(mb_substr(preg_replace('/\s+/u', '', $customer->name), 0, 2)) }}
                @endif
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="truncate text-xl font-extrabold">{{ $customer->name }}</h2>
                    <span class="rounded-full bg-pink-50 px-2.5 py-1 text-xs font-bold text-[#bd2169] ring-1 ring-inset ring-pink-200">Customer</span>
                </div>
                <p class="mt-1 text-sm text-[#94677e]">{{ $customer->email ?? $customer->contact_number }}</p>
            </div>
        </section>

        <form method="POST" action="{{ route('customer.profile.picture.update') }}" enctype="multipart/form-data" class="card-entry-animation space-y-4 rounded-2xl border border-[#f1e2e9] bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @method('PATCH')
            <div>
                <h2 class="font-bold">Profile picture</h2>
                <p class="mt-1 text-xs text-[#94677e]">Upload a JPG, PNG, or WebP image up to 2 MB, then crop it to fit.</p>
            </div>

            <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                <div class="grid size-32 shrink-0 place-items-center overflow-hidden rounded-full bg-pink-100 text-3xl font-bold text-[#bd2169] ring-4 ring-pink-50">
                    @if ($customer->profile_picture_path)
                        <img data-profile-picture-preview src="{{ asset('storage/'.$customer->profile_picture_path) }}" alt="Your profile picture" class="size-full object-cover">
                    @else
                        <img data-profile-picture-preview alt="Your selected profile picture" class="hidden size-full object-cover">
                        <span data-profile-picture-initials>{{ strtoupper(mb_substr(preg_replace('/\s+/u', '', $customer->name), 0, 2)) }}</span>
                    @endif
                </div>

                <div class="min-w-0 space-y-3">
                    <div>
                        <label for="customer-profile-picture" class="mb-1 block text-xs font-semibold text-[#54263f]">Choose a picture</label>
                        <input id="customer-profile-picture" name="profile_picture" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-profile-picture-input aria-describedby="customer-profile-picture-help" class="block w-full max-w-sm text-sm text-[#805c70] file:mr-3 file:rounded-lg file:border-0 file:bg-pink-50 file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#bd2169] hover:file:bg-pink-100">
                        <p id="customer-profile-picture-help" class="mt-1 text-xs text-[#94677e]">JPG, PNG, or WebP only. Maximum file size: 2 MB.</p>
                        @error('profile_picture')<p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p>@enderror
                        <p data-profile-picture-error class="mt-1 hidden text-xs text-rose-600" role="alert"></p>
                    </div>

                    @if ($customer->profile_picture_path)
                        <button type="button" data-modal-trigger data-modal-target="remove-customer-profile-picture-confirmation" class="inline-flex items-center gap-2 rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>Remove profile picture
                        </button>
                    @endif
                </div>
            </div>

            <dialog data-profile-picture-cropper class="m-auto w-[min(32rem,calc(100vw-2rem))] max-w-none rounded-xl border border-pink-200 bg-[#fff9fc] p-5 text-[#5d2943] shadow-xl backdrop:bg-slate-900/40 sm:p-7">
                <div class="space-y-5">
                    <div>
                        <h2 class="text-center text-lg font-bold">Crop profile picture</h2>
                        <p class="mt-1 text-xs text-slate-500">Drag the circle to move the crop area. Drag any corner handle to resize it.</p>
                    </div>
                    <div data-profile-picture-crop-frame tabindex="0" role="group" class="relative mx-auto aspect-square w-full max-w-md touch-none cursor-move overflow-hidden rounded-xl bg-slate-900 ring-4 ring-pink-100" aria-label="Square image preview with a movable and resizable circular crop area. Drag outside the circle to reposition the image, or use arrow keys.">
                        <img data-profile-picture-crop-image alt="Crop your profile picture" draggable="false" class="pointer-events-none absolute max-w-none select-none">
                        <span data-profile-picture-crop-circle tabindex="0" role="group" aria-label="Crop circle. Arrow keys move it; hold Shift and use arrow keys to resize." class="pointer-events-auto absolute left-0 top-0 cursor-move rounded-full border-2 border-dashed border-white shadow-[0_0_0_9999px_rgb(15_23_42_/_45%)]">
                            <span data-profile-picture-crop-resize="top-left" class="absolute -left-1.5 -top-1.5 size-3 cursor-nwse-resize rounded-full border border-slate-700 bg-white shadow" aria-hidden="true"></span>
                            <span data-profile-picture-crop-resize="top-right" class="absolute -right-1.5 -top-1.5 size-3 cursor-nesw-resize rounded-full border border-slate-700 bg-white shadow" aria-hidden="true"></span>
                            <span data-profile-picture-crop-resize="bottom-left" class="absolute -bottom-1.5 -left-1.5 size-3 cursor-nesw-resize rounded-full border border-slate-700 bg-white shadow" aria-hidden="true"></span>
                            <span data-profile-picture-crop-resize="bottom-right" class="absolute -bottom-1.5 -right-1.5 size-3 cursor-nwse-resize rounded-full border border-slate-700 bg-white shadow" aria-hidden="true"></span>
                        </span>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        <button type="button" data-profile-picture-cancel class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50">Cancel</button>
                        <button type="button" data-profile-picture-crop class="rounded-lg bg-[#d92d7d] px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-[#bd2169]">Use this crop</button>
                    </div>
                </div>
            </dialog>

            <div class="flex justify-end">
                <button type="submit" data-loading-button data-loading-message="Saving picture..." class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#d92d7d] px-6 text-sm font-bold text-white shadow-sm transition hover:bg-[#bd2169] disabled:cursor-not-allowed disabled:opacity-70">
                    <span data-loading-spinner class="hidden size-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                    <span data-loading-text><i class="fa-solid fa-floppy-disk mr-1" aria-hidden="true"></i>Save picture</span>
                </button>
            </div>
        </form>

        @if ($customer->profile_picture_path)
            <dialog id="remove-customer-profile-picture-confirmation" data-modal-dialog class="m-auto w-[min(26rem,calc(100vw-2rem))] max-w-none rounded-xl border border-pink-200 bg-[#fff9fc] p-5 text-[#5d2943] shadow-xl backdrop:bg-slate-900/40">
                <div class="space-y-4">
                    <div>
                        <h2 class="text-center text-lg font-bold">Remove profile picture?</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Your profile will show your initials until you add another picture.</p>
                    </div>
                    <form method="POST" action="{{ route('customer.profile.picture.update') }}" class="flex justify-end gap-2">
                        @csrf
                        @method('PATCH')
                        <button type="button" data-modal-close class="rounded-lg border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50">Cancel</button>
                        <button type="submit" name="remove_profile_picture" value="1" class="rounded-lg bg-red-600 px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-red-700">Remove picture</button>
                    </form>
                </div>
            </dialog>
        @endif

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
