<?php

namespace App\Http\Requests\Catalog;

use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('catalog.products.update')
            && $this->user()->can('catalog.prices.update');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $variant = $this->route('variant');

        return [
            'sku' => [
                'required',
                'string',
                'max:100',
                Rule::unique('product_variants', 'sku')->ignore(
                    $variant instanceof ProductVariant ? $variant->getKey() : null,
                ),
            ],
            'price' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'is_active' => ['required', 'boolean'],
            'options' => ['sometimes', 'array', 'max:20'],
            'options.*.name' => ['required', 'string', 'max:80'],
            'options.*.value' => ['required', 'string', 'max:120'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $options = $this->input('options', []);

                if (! is_array($options)) {
                    return;
                }

                $names = [];

                foreach ($options as $option) {
                    if (is_array($option) && is_string($option['name'] ?? null) && trim($option['name']) !== '') {
                        $names[] = mb_strtolower(trim($option['name']));
                    }
                }

                if (count($names) !== count(array_unique($names))) {
                    $validator->errors()->add('options', __('Option names must be unique for each variant.'));
                }
            },
        ];
    }
}
