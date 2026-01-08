<?php

namespace Shibin\Quiqup\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @property-read string $payment_mode
 * @method mixed input(string $key, $default = null)
 */
class CreateOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Service Type
            'kind' => ['required', Rule::in(['partner_same_day', 'partner_next_day', 'partner_4hr', 'partner_return'])],

            // Payment Logic: Amount depends on the mode
            'payment_mode' => ['required', Rule::in(['pre_paid', 'paid_on_delivery'])],
            'payment_amount' => [
                'required',
                'numeric',
                function ($attribute, $value, $fail) {
                    // Safe way to get the sibling field 'payment_mode'
                    $mode = $this->input('payment_mode');

                    if ($mode === 'pre_paid' && $value != 0) {
                        $fail('The payment amount must be 0 for prepaid orders.');
                    }

                    if ($mode === 'paid_on_delivery' && $value < 1) {
                        $fail('The payment amount must be at least 1 for COD orders.');
                    }
                },
            ],

            // Origin Validation
            'origin' => 'required|array',
            'origin.contact_name' => 'required|string',
            'origin.contact_phone' => 'required|string',
            'origin.address' => 'required|array',
            'origin.address.address1' => 'required|string',

            // Destination Validation
            'destination' => 'required|array',
            'destination.contact_name' => 'required|string',
            'destination.contact_phone' => 'required|string',
            'destination.address' => 'required|array',
            'destination.address.address1' => 'required|string',

            // Items (Parcels)
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string',
            'items.*.quantity' => 'required|integer|in:1', // Must be 1 per parcel object
            'items.*.parcel_barcode' => 'nullable|string',

            // Identifiers
            'partner_order_id' => 'nullable|string',
            'billing_identifier' => 'nullable|string',
        ];
    }
}
