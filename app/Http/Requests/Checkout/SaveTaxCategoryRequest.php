<?php

namespace App\Http\Requests\Checkout;

use App\Models\TaxCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTaxCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('checkout.tax.manage') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $category = $this->route('taxCategory');

        return [
            'code' => [
                'required',
                'string',
                'alpha_dash:ascii',
                'lowercase',
                'max:64',
                Rule::unique('tax_categories', 'code')->ignore(
                    $category instanceof TaxCategory ? $category->getKey() : null,
                ),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('tax_categories', 'name')->ignore(
                    $category instanceof TaxCategory ? $category->getKey() : null,
                ),
            ],
            'rate' => ['required', 'string', 'numeric', 'decimal:0,2', 'between:0,100'],
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
