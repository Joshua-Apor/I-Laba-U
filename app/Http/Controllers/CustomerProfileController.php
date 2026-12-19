<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $customer = $request->user('customer');

        return view('customer.profile', [
            'customer' => $customer,
            // Nudge customers who never changed the password staff gave them.
            'usingDefaultPassword' => $customer->password !== null
                && Hash::check(Customer::defaultPasswordFor($customer->name), $customer->password),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'contact_number' => preg_replace('/\D+/', '', (string) $request->input('contact_number', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_number' => [
                'required', 'string', 'regex:/^09\d{9}$/',
                Rule::unique('customers', 'contact_number')->ignore($customer->customer_id, 'customer_id')->whereNull('deleted_at'),
            ],
            'email' => [
                'nullable', 'email', 'max:255',
                Rule::unique('customers', 'email')->ignore($customer->customer_id, 'customer_id')->whereNull('deleted_at'),
            ],
        ], [
            'contact_number.regex' => 'Enter a mobile number in the format 09XX-XXX-XXXX.',
            'contact_number.unique' => 'That mobile number is already registered to another customer.',
            'email.unique' => 'That email address is already registered to another customer.',
        ]);

        $customer->forceFill([
            'name' => $validated['name'],
            'contact_number' => $validated['contact_number'],
            'email' => $validated['email'] !== '' ? $validated['email'] : null,
        ])->save();

        return redirect()->route('customer.profile')->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $customer = $request->user('customer');

        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password:customer'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'Your new password must be different from your current password.',
        ]);

        $customer->password = $validated['password'];
        $customer->save();

        return redirect()->route('customer.profile')->with('success', 'Password updated successfully.');
    }
}
