<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerSignupController extends Controller
{
    public function create(): View
    {
        return view('auth.customer-signup');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'contact_number' => preg_replace('/\D+/', '', (string) $request->input('contact_number', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'contact_number.regex' => 'Enter a mobile number in the format 09XX-XXX-XXXX.',
        ]);

        $customer = Customer::query()
            ->whereRaw('LOWER(email) = ?', [$validated['email']])
            ->first();

        if ($customer !== null && $customer->password !== null && ! $customer->hasDefaultPassword()) {
            return back()
                ->withErrors(['email' => 'An account with this email already exists.'])
                ->withInput($request->only('name', 'contact_number', 'email'));
        }

        if ($customer !== null) {
            $storedContactNumber = preg_replace('/\D+/', '', $customer->contact_number);
            $detailsMatch = $storedContactNumber === $validated['contact_number']
                && mb_strtolower(trim($customer->name)) === mb_strtolower(trim($validated['name']));

            if (! $detailsMatch) {
                return back()
                    ->withErrors(['email' => 'We could not match those details to a customer record. Please contact the shop for help.'])
                    ->withInput($request->only('name', 'contact_number', 'email'));
            }

            $customer->password = $validated['password'];
            $customer->save();
        } else {
            Customer::query()->create([
                'name' => trim($validated['name']),
                'contact_number' => $validated['contact_number'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
        }

        return redirect()->route('customer.login')->with(
            'success',
            'Your customer account was created. Sign in to continue.',
        );
    }
}
