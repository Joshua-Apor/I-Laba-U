<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone_number' => preg_replace('/\\D+/', '', (string) $this->input('phone_number', '')),
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'employee';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'regex:/^09\\d{9}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,customer_id'],
            'order_type' => ['required', 'string', Rule::in(['Drop Off', 'Self Service'])],
            'weight' => ['nullable', 'required_if:order_type,Drop Off', 'numeric', 'min:0.1', 'max:10'],
            'self_service_loads' => ['nullable', 'required_if:order_type,Self Service', 'integer', 'min:1', 'max:100'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('product_and_service', 'item_id')->whereNull('deleted_at'),
            ],
            'service_quantities' => ['sometimes', 'array'],
            'service_quantities.*' => ['required', 'integer', 'min:1', 'max:999'],
            'special_request' => ['nullable', 'string', 'max:1000'],
            'special_request_price' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'payment_method' => ['required', 'string', 'in:Cash,GCash'],
            'amount_paid' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $orderType = $this->input('order_type');
            $serviceIds = $this->input('services', []);

            if (in_array($orderType, ['Drop Off', 'Self Service'], true) && is_array($serviceIds)) {
                $selectedServices = DB::table('product_and_service')
                    ->whereIn('item_id', $serviceIds)
                    ->whereNull('deleted_at')
                    ->get(['item_name', 'is_primary_service', 'available_for']);
                $primaryServices = $selectedServices->where('is_primary_service', true);
                $hasRequiredBaseService = $primaryServices->count() === 1
                    && $primaryServices->first()->available_for === $orderType;
                $hasWrongBaseService = $primaryServices->count() !== 1 || $primaryServices->first()?->available_for !== $orderType;

                if (! $hasRequiredBaseService || $hasWrongBaseService) {
                    $validator->errors()->add('services', 'Please select the laundry service again.');
                } else {
                    $hasUnavailableService = $selectedServices
                        ->where('is_primary_service', false)
                        ->contains(fn (object $service): bool => ! in_array($service->available_for, [$orderType, 'All', 'Both'], true));

                    if ($hasUnavailableService) {
                        $validator->errors()->add('services', 'Some selected services are not available for this laundry type.');
                    }
                }
            }
            if ($validator->errors()->hasAny(['phone_number', 'customer_id'])) {
                return;
            }

            $selectedCustomerId = $this->input('customer_id');

            if ($selectedCustomerId !== null && $selectedCustomerId !== '') {
                $selectedCustomer = DB::table('customers')
                    ->where('customer_id', $selectedCustomerId)
                    ->value('contact_number');

                if ($selectedCustomer !== $this->input('phone_number')) {
                    $validator->errors()->add('phone_number', 'The selected customer does not match this phone number. Choose the customer again.');
                }

                return;
            }

            $existingCustomerId = DB::table('customers')
                ->where('contact_number', $this->input('phone_number'))
                ->value('customer_id');

            if ($existingCustomerId !== null) {
                $validator->errors()->add(
                    'phone_number',
                    'This phone number is already registered. Choose the existing customer or enter a different number.',
                );
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone_number.regex' => 'Phone number must use the format 09XX-XXX-XXXX.',
            'weight.max' => 'Drop-off orders are limited to 10 kg.',
        ];
    }
}
