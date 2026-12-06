<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $services = DB::table('product_and_service')
            ->whereNull('deleted_at')
            ->orderBy('item_name')
            ->get(['item_id as service_id', 'item_name as service_name', 'item_type', 'is_primary_service', 'description', 'base_price', 'price_unit', 'available_for']);

        return view('manager.services', ['services' => $services]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $validated = $request->validate([
            'service_name' => ['required', 'string', 'max:255', Rule::unique('product_and_service', 'item_name')->whereNull('deleted_at')],
            'item_type' => ['required', Rule::in(['Product', 'Service'])],
            'base_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'price_unit' => ['required', 'string', 'max:30'],
            'available_for' => ['required', Rule::in(['Drop Off', 'Self Service', 'Both'])],
            'is_primary_service' => ['sometimes', 'boolean'],
        ]);

        $isPrimaryService = (bool) ($validated['is_primary_service'] ?? false);

        if ($isPrimaryService && $validated['available_for'] === 'Both') {
            throw ValidationException::withMessages([
                'is_primary_service' => 'A main service must be assigned to Drop Off or Self Service.',
            ]);
        }

        if ($isPrimaryService && DB::table('product_and_service')->where('is_primary_service', true)->where('available_for', $validated['available_for'])->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages([
                'is_primary_service' => 'A main service is already set for this order type.',
            ]);
        }

        DB::table('product_and_service')->insert([
            'item_name' => $validated['service_name'],
            'item_type' => $validated['item_type'],
            'is_primary_service' => $isPrimaryService,
            'description' => null,
            'base_price' => $validated['base_price'],
            'price_unit' => $validated['price_unit'],
            'available_for' => $validated['available_for'],
        ]);

        return redirect()->route('manager.services')->with('success', 'Service added.');
    }

    public function destroy(Request $request, int $service): RedirectResponse
    {
        abort_unless($request->user()?->role === 'manager', 403);

        $serviceRecord = DB::table('product_and_service')
            ->where('item_id', $service)
            ->whereNull('deleted_at')
            ->first(['item_id', 'item_name', 'is_primary_service']);

        abort_if($serviceRecord === null, 404);
        abort_if((bool) $serviceRecord->is_primary_service, 403);
        $expectedName = trim($serviceRecord->item_name);

        $request->merge(['confirmation_name' => $request->string('confirmation_name')->trim()->toString()]);
        $request->validate([
            'confirmation_name' => ['required', 'string', Rule::in([$expectedName])],
        ]);

        DB::table('product_and_service')
            ->where('item_id', $serviceRecord->item_id)
            ->update(['deleted_at' => now()]);

        return redirect()->route('manager.services')->with('success', 'Service deleted.');
    }
}
