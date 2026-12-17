<?php

namespace App\Http\Requests\Fulfillment;

use Illuminate\Foundation\Http\FormRequest;

class ReconcileCodCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('fulfillment.cod.reconcile') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'string', 'regex:/^(0|[1-9]\\d{0,9})(?:\\.\\d{1,2})?$/D'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
