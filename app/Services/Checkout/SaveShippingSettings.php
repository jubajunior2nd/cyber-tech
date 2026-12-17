<?php

namespace App\Services\Checkout;

use App\Models\CheckoutShippingSetting;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveShippingSettings
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{flat_rate: string, delivery_estimate: string, tax_rate: string, tax_inclusive: bool|int|string, reason: string}  $data
     */
    public function handle(User $actor, array $data): CheckoutShippingSetting
    {
        return DB::transaction(function () use ($actor, $data): CheckoutShippingSetting {
            Gate::forUser($actor)->authorize('checkout.settings.manage');

            $setting = CheckoutShippingSetting::query()->firstOrCreate(
                ['setting_key' => CheckoutShippingSetting::KEY],
                ['country_code' => 'BD'],
            );
            $setting = CheckoutShippingSetting::query()
                ->whereKey(CheckoutShippingSetting::KEY)
                ->lockForUpdate()
                ->firstOrFail();

            $before = $this->snapshot($setting);
            $setting->fill([
                'flat_rate' => $data['flat_rate'],
                'delivery_estimate' => $data['delivery_estimate'],
                'tax_rate' => $data['tax_rate'],
                'tax_inclusive' => filter_var($data['tax_inclusive'], FILTER_VALIDATE_BOOLEAN),
                'updated_by' => $actor->getKey(),
            ]);
            $setting->save();

            $this->auditLogger->record(
                $actor,
                'checkout.shipping-settings.updated',
                $setting,
                $before,
                $this->snapshot($setting),
                $data['reason'],
            );

            return $setting;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(CheckoutShippingSetting $setting): array
    {
        return [
            'country_code' => $setting->country_code,
            'flat_rate' => $setting->flat_rate,
            'delivery_estimate' => $setting->delivery_estimate,
            'tax_rate' => $setting->tax_rate,
            'tax_inclusive' => $setting->tax_inclusive,
        ];
    }
}
