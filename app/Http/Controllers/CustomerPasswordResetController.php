<?php

namespace App\Http\Controllers;

use App\Mail\PasswordResetCode as PasswordResetCodeMail;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class CustomerPasswordResetController extends Controller
{
    public function sendCode(Request $request): RedirectResponse
    {
        $request->session()->flash('customer_password_reset_stage', 'email');

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $limiterKey = 'customer-password-reset-email:'.hash('sha256', $email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($limiterKey, 3)) {
            return back()->withErrors([
                'email' => 'Please wait a minute before requesting another code.',
            ]);
        }

        RateLimiter::hit($limiterKey, 60);
        DB::table('customer_password_reset_codes')->where('expires_at', '<=', now())->delete();

        $customer = Customer::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if ($customer === null) {
            $request->session()->put('customer_password_reset', [
                'stage' => 'code',
                'email' => $email,
                'record_id' => null,
            ]);

            return redirect()->route('customer.login')->with(
                'customer_password_reset_notice',
                'If an account exists for that email, a six-digit code has been sent.',
            );
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('customer_password_reset_codes')->updateOrInsert(
            ['email' => $email],
            [
                'token_hash' => Hash::make($code),
                'expires_at' => $now->copy()->addMinutes(10),
                'attempts' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        $resetCode = DB::table('customer_password_reset_codes')->where('email', $email)->first(['id']);
        $request->session()->put('customer_password_reset', [
            'stage' => 'code',
            'email' => $email,
            'record_id' => $resetCode->id,
        ]);

        try {
            Mail::to($customer->email)->send(new PasswordResetCodeMail($code));
        } catch (Throwable $exception) {
            report($exception);
            DB::table('customer_password_reset_codes')->where('id', $resetCode->id)->delete();
            $request->session()->forget('customer_password_reset');
            $request->session()->flash('customer_password_reset_stage', 'email');

            return back()->withErrors([
                'email' => 'The reset email could not be sent. Please try again later.',
            ]);
        }

        return redirect()->route('customer.login')->with(
            'customer_password_reset_notice',
            'If an account exists for that email, a six-digit code has been sent.',
        );
    }

    public function verifyCode(Request $request): RedirectResponse
    {
        $reset = $request->session()->get('customer_password_reset');

        if (! is_array($reset) || ($reset['stage'] ?? null) !== 'code') {
            $request->session()->flash('customer_password_reset_stage', 'email');

            return redirect()->route('customer.login')->withErrors([
                'email' => 'Start a password reset request first.',
            ]);
        }

        $request->session()->flash('customer_password_reset_stage', 'code');
        $validated = $request->validate(['code' => ['required', 'digits:6']]);

        $resetCode = isset($reset['record_id'])
            ? DB::table('customer_password_reset_codes')
                ->where('id', $reset['record_id'])
                ->where('email', $reset['email'])
                ->first()
            : null;

        if ($resetCode === null || Carbon::parse($resetCode->expires_at)->isPast()) {
            if ($resetCode !== null) {
                DB::table('customer_password_reset_codes')->where('id', $resetCode->id)->delete();
            }

            return back()->withErrors(['code' => 'That code is invalid or expired. Request a new code and try again.']);
        }

        if (! Hash::check($validated['code'], $resetCode->token_hash)) {
            $attempts = $resetCode->attempts + 1;

            if ($attempts >= 5) {
                DB::table('customer_password_reset_codes')->where('id', $resetCode->id)->delete();
            } else {
                DB::table('customer_password_reset_codes')->where('id', $resetCode->id)->update(['attempts' => $attempts]);
            }

            return back()->withErrors([
                'code' => $attempts >= 5
                    ? 'Too many incorrect attempts. Request a new code.'
                    : 'That code is incorrect. Check the email and try again.',
            ]);
        }

        $customer = Customer::query()->whereRaw('LOWER(email) = ?', [$reset['email']])->first();

        if ($customer === null) {
            DB::table('customer_password_reset_codes')->where('id', $resetCode->id)->delete();

            return back()->withErrors(['code' => 'That code is invalid or expired. Request a new code and try again.']);
        }

        DB::table('customer_password_reset_codes')->where('id', $resetCode->id)->delete();
        $request->session()->put('customer_password_reset', [
            'stage' => 'password',
            'customer_id' => $customer->getKey(),
            'verified_until' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('customer.login')->with(
            'customer_password_reset_notice',
            'Code verified. Choose a new password.',
        );
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $reset = $request->session()->get('customer_password_reset');

        if (! is_array($reset)
            || ($reset['stage'] ?? null) !== 'password'
            || now()->timestamp > ($reset['verified_until'] ?? 0)) {
            $request->session()->forget('customer_password_reset');
            $request->session()->flash('customer_password_reset_stage', 'email');

            return redirect()->route('customer.login')->withErrors([
                'email' => 'Your verification expired. Request a new code to continue.',
            ]);
        }

        $request->session()->flash('customer_password_reset_stage', 'password');
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $customer = Customer::query()->find($reset['customer_id']);

        if ($customer === null) {
            $request->session()->forget('customer_password_reset');
            $request->session()->flash('customer_password_reset_stage', 'email');

            return redirect()->route('customer.login')->withErrors([
                'email' => 'That account is no longer available. Request a new code.',
            ]);
        }

        $customer->password = $validated['password'];
        $customer->save();
        $request->session()->forget('customer_password_reset');
        $request->session()->forget('customer_password_reset_stage');

        return redirect()->route('customer.login')->with(
            'success',
            'Your password was reset. You can now sign in.',
        );
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('customer_password_reset');
        $request->session()->forget('customer_password_reset_stage');

        return redirect()->route('customer.login');
    }
}
