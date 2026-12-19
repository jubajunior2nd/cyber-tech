<?php

namespace App\Http\Requests\Customers;

use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'label' => ['required', 'string', Rule::in(['Home', 'Office'])],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'regex:/^01\d{9}$/D'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'division' => ['required', 'string', Rule::in(array_keys(config('bangladesh-addresses', [])))],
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
            'password' => ['prohibited'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $division = $this->string('division')->toString();
            $district = $this->string('district')->toString();
            $city = $this->string('city')->toString();
            $locations = config('bangladesh-addresses', []);

            $districts = array_keys($locations[$division] ?? []);
            if ($district !== '' && ! in_array($district, $districts, true)) {
                $validator->errors()->add('district', __('The selected district is not valid for this division.'));
            }

            $areas = $locations[$division][$district] ?? [];
            if ($city !== '' && ! in_array($city, $areas, true)) {
                $validator->errors()->add('city', __('The selected upazila or metropolitan area is not valid for this district.'));
            }
        });
    }

    /**
     * @return array{
     *     label: string,
     *     recipient_name: string,
     *     recipient_phone: string,
     *     recipient_email: string,
     *     division: string,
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
            'recipient_email' => $this->filled('recipient_email')
                ? $this->string('recipient_email')->toString()
                : null,
            'address_line1' => $this->string('address_line1')->toString(),
            'address_line2' => $this->filled('address_line2')
                ? $this->string('address_line2')->toString()
                : null,
            'division' => $this->string('division')->toString(),
            'district' => $this->string('district')->toString(),
            'city' => $this->string('city')->toString(),
            'postal_code' => $this->filled('postal_code')
                ? $this->string('postal_code')->toString()
                : null,
            'is_default' => $this->boolean('is_default'),
        ];
    }
}
