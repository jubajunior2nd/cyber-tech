<?php

namespace App\Http\Requests\Catalog;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->route('product') instanceof Product
            ? 'catalog.products.update'
            : 'catalog.products.create';

        return $this->user()?->can($permission) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'brand_id' => [
                'nullable',
                'integer',
                Rule::exists('brands', 'id')->where('is_active', true),
            ],
            'tax_category_id' => $this->user()?->can('catalog.tax.assign')
                ? [
                    'nullable',
                    'integer',
                    Rule::exists('tax_categories', 'id')->where('is_active', true),
                ]
                : ['prohibited'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'status' => ['required', Rule::in(Product::STATUSES)],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
