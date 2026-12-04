<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{


    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:255', Rule::unique('services', 'service_name')->whereNull('deleted_at')],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'price_unit' => ['required', 'string', 'max:30'],
            'available_for' => ['required', Rule::in(['Drop Off', 'Self Service', 'Both'])],
        ]);

        DB::table('services')->insert([
            'service_name' => $validated['service_name'],
            'description' => null,
            'base_price' => $validated['base_price'],
            'price_unit' => $validated['price_unit'],
            'available_for' => $validated['available_for'],
        ]);

        return redirect()->route('manager.services')->with('success', 'Service added.');
    }


}