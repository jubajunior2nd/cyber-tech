<?php

namespace App\Http\Requests\Customers;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class SaveCustomerAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        if ($this->isMethod('post')) {
            return true;
        }

        $address = $this->route('address');

        return $address instanceof CustomerAddress
            && $user->customerAddresses()->whereKey($address->getKey())->exists();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:80'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'regex:/^\+[1-9]\d{7,14}$/D'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:24'],
            'is_default' => ['sometimes', 'boolean'],
            'user_id' => ['prohibited'],
            'country_code' => ['prohibited'],
            'role' => ['prohibited'],
            'role_id' => ['prohibited'],
            'roles' => ['prohibited'],
            'permissions' => ['prohibited'],
            'is_active' => ['prohibited'],
            'email' => ['prohibited'],
            'recipient_email' => ['prohibited'],
            'password' => ['prohibited'],
        ];
    }

    /**
     * @return array{
     *     label: string,
     *     recipient_name: string,
     *     recipient_phone: string,
     *     address_line1: string,
     *     address_line2: string|null,
     *     district: string,
     *     city: string,
     *     postal_code: string|null,
     *     is_default: bool
     * }
     */
    public function addressData(): array
    {
        return [
            'label' => $this->string('label')->toString(),
            'recipient_name' => $this->string('recipient_name')->toString(),
            'recipient_phone' => $this->string('recipient_phone')->toString(),
            'address_line1' => $this->string('address_line1')->toString(),
            'address_line2' => $this->filled('address_line2')
                ? $this->string('address_line2')->toString()
                : null,
            'district' => $this->string('district')->toString(),
            'city' => $this->string('city')->toString(),
            'postal_code' => $this->filled('postal_code')
                ? $this->string('postal_code')->toString()
                : null,
            'is_default' => $this->boolean('is_default'),
        ];
    }
}
