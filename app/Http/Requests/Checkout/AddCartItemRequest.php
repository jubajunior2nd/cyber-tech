<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'between:1,99'],
            'price' => ['prohibited'],
            'unit_price' => ['prohibited'],
            'total' => ['prohibited'],
            'user_id' => ['prohibited'],
            'payment_status' => ['prohibited'],
        ];
    }
}
