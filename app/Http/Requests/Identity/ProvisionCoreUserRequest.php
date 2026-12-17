<?php

namespace App\Http\Requests\Identity;

use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProvisionCoreUserRequest extends FormRequest
{
    use ProfileValidationRules;

    public function authorize(): bool
    {
        $actor = $this->user();

        if (! $actor instanceof User) {
            return false;
        }

        return match ($this->input('type')) {
            'customer' => $actor->can('identity.customers.create'),
            'staff' => $actor->can('identity.staff.create')
                && $actor->can('identity.roles.assign'),
            default => $actor->can('identity.customers.create')
                || $actor->can('identity.staff.create'),
        };
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isStaff = $this->input('type') === 'staff';

        return [
            'type' => ['required', Rule::in(['customer', 'staff'])],
            ...$this->profileRules(),
            'job_title' => $isStaff ? ['required', 'string', 'max:255'] : ['prohibited'],
            'roles' => $isStaff ? ['required', 'array', 'min:1', 'max:10'] : ['prohibited'],
            'roles.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
            'reason' => ['required', 'string', 'max:1000'],
            'password' => ['prohibited'],
            'is_active' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'phone_verified_at' => ['prohibited'],
            'session_version' => ['prohibited'],
            'user_id' => ['prohibited'],
            'role' => ['prohibited'],
            'role_id' => ['prohibited'],
            'permissions' => ['prohibited'],
            'staff_profile' => ['prohibited'],
        ];
    }
}
