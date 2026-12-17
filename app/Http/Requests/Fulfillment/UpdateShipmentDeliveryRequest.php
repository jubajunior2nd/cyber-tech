<?php

namespace App\Http\Requests\Fulfillment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('fulfillment.shipments.update') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['out_for_delivery', 'delivered', 'failed'])],
            'reason' => ['required', 'string', 'max:1000'],
            'cod_amount' => [
                'required_if:status,delivered',
                'prohibited_unless:status,delivered',
                'string',
                'regex:/^(0|[1-9]\\d{0,9})(?:\\.\\d{1,2})?$/D',
            ],
            'order_id' => ['prohibited'],
            'order_status' => ['prohibited'],
            'payment_status' => ['prohibited'],
            'fulfillment_status' => ['prohibited'],
            'delivery_agent_id' => ['prohibited'],
        ];
    }
}
