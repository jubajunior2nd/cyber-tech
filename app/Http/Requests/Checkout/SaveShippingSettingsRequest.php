<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class SaveShippingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('checkout.settings.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'flat_rate' => ['required', 'string', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'delivery_estimate' => ['required', 'string', 'max:255'],
            'tax_rate' => ['required', 'string', 'numeric', 'decimal:0,2', 'between:0,100'],
            'tax_inclusive' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
