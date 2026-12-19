<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('customer.portal');
        }

        return view('auth.customer-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = mb_strtolower(trim($validated['identifier']));

        if (! Auth::guard('customer')->attempt([
            'email' => $email,
            'password' => $validated['password'],
        ])) {
            return back()
                ->withErrors(['identifier' => 'Those customer sign-in details do not match our records.'])
                ->onlyInput('identifier');
        }

        $request->session()->regenerate();

        return redirect()->route('customer.portal')->with('success', 'Signed in successfully.');
    }

    public function portal(Request $request): View
    {
        return view('customer.portal', ['customer' => $request->user('customer')]);
    }

    public function orders(Request $request): View
    {
        return view('customer.orders', ['customer' => $request->user('customer')]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('customer.login')->with('success', 'Signed out successfully.');
    }
}
