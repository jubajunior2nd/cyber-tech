<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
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
            'quantity' => ['required', 'integer', 'between:1,99'],
            'price' => ['prohibited'],
            'unit_price' => ['prohibited'],
            'total' => ['prohibited'],
            'user_id' => ['prohibited'],
            'payment_status' => ['prohibited'],
        ];
    }
}
