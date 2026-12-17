<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class CheckoutValidationRequest extends FormRequest
{
    /**
     * @return array{
     *     name: string,
     *     email: string,
     *     phone: string,
     *     address_line1: string,
     *     address_line2: string|null,
     *     district: string,
     *     city: string,
     *     postal_code: string|null,
     *     country_code: string
     * }
     */
    public function orderDetails(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'email' => $this->string('email')->toString(),
            'phone' => $this->string('phone')->toString(),
            'address_line1' => $this->string('address_line1')->toString(),
            'address_line2' => $this->filled('address_line2')
                ? $this->string('address_line2')->toString()
                : null,
            'district' => $this->string('district')->toString(),
            'city' => $this->string('city')->toString(),
            'postal_code' => $this->filled('postal_code')
                ? $this->string('postal_code')->toString()
                : null,
            'country_code' => $this->string('country_code')->toString(),
        ];
    }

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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{1,14}$/D'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:24'],
            'country_code' => ['required', Rule::in(['BD'])],
            'price' => ['prohibited'],
            'subtotal' => ['prohibited'],
            'shipping' => ['prohibited'],
            'tax' => ['prohibited'],
            'total' => ['prohibited'],
            'payment_status' => ['prohibited'],
            'payment_method' => ['prohibited'],
            'user_id' => ['prohibited'],
            'order_id' => ['prohibited'],
            'order_number' => ['prohibited'],
            'status' => ['prohibited'],
            'fulfillment_status' => ['prohibited'],
            'currency' => ['prohibited'],
            'quantity' => ['prohibited'],
            'variant_id' => ['prohibited'],
            'items' => ['prohibited'],
            'stock' => ['prohibited'],
            'discount' => ['prohibited'],
            'cod_amount' => ['prohibited'],
            'guest_lookup_token' => ['prohibited'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            redirect()->route('checkout.show')->withErrors($validator),
        );
    }
}
