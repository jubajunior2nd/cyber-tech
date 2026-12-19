<?php

namespace App\Services\Customers;

use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;

class ManageCustomerAddresses
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{
     *     label: string,
     *     recipient_name: string,
     *     recipient_phone: string,
     *     recipient_email: string|null,
     *     division: string,
     *     address_line1: string,
     *     address_line2: string|null,
     *     district: string,
     *     city: string,
     *     postal_code: string|null,
     *     is_default: bool
     * }  $data
     */
    public function create(User $actor, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($actor, $data): CustomerAddress {
            $user = User::query()->whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
            $defaultAddressIdBefore = $user->customerAddresses()
                ->whereNotNull('is_default')
                ->value('id');
            $isDefault = $data['is_default'] || ! $user->customerAddresses()->exists();

            if ($isDefault) {
                $this->clearDefault($user);
            }

            $address = $user->customerAddresses()->create([
                ...$data,
                'country_code' => 'BD',
                'is_default' => $isDefault ? true : null,
            ]);

            $this->auditLogger->record(
                $user,
                'customers.address.created',
                $user,
                ['default_address_id' => $defaultAddressIdBefore],
                [
                    'address_id' => $address->getKey(),
                    'is_default' => $isDefault,
                    'default_address_id' => $isDefault
                        ? $address->getKey()
                        : $defaultAddressIdBefore,
                ],
                __('Customer created a delivery address.'),
            );

            return $address;
        });
    }

    /**
     * @param  array{
     *     label: string,
     *     recipient_name: string,
     *     recipient_phone: string,
     *     recipient_email: string|null,
     *     division: string,
     *     address_line1: string,
     *     address_line2: string|null,
     *     district: string,
     *     city: string,
     *     postal_code: string|null,
     *     is_default: bool
     * }  $data
     */
    public function update(User $actor, int $addressId, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($actor, $addressId, $data): CustomerAddress {
            $user = User::query()->whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
            $address = $user->customerAddresses()
                ->whereKey($addressId)
                ->lockForUpdate()
                ->firstOrFail();
            $defaultAddressIdBefore = $user->customerAddresses()
                ->whereNotNull('is_default')
                ->value('id');

            if ($data['is_default']) {
                $this->clearDefault($user, $addressId);
            }

            $address->fill($data);
            $address->is_default = $data['is_default'] ? true : null;
            $changedFields = array_values(array_intersect(
                array_keys($address->getDirty()),
                [
                    'label',
                    'recipient_name',
                    'recipient_phone',
                    'address_line1',
                    'address_line2',
                    'district',
                    'city',
                    'postal_code',
                    'division',
                    'recipient_email',
                    'is_default',
                ],
            ));
            $address->save();
            $defaultAddressIdAfter = $user->customerAddresses()
                ->whereNotNull('is_default')
                ->value('id');

            $this->auditLogger->record(
                $user,
                'customers.address.updated',
                $user,
                [
                    'address_id' => $address->getKey(),
                    'default_address_id' => $defaultAddressIdBefore,
                ],
                [
                    'address_id' => $address->getKey(),
                    'changed_fields' => $changedFields,
                    'default_address_id' => $defaultAddressIdAfter,
                ],
                __('Customer updated a delivery address.'),
            );

            return $address;
        });
    }

    public function delete(User $actor, int $addressId): void
    {
        DB::transaction(function () use ($actor, $addressId): void {
            $user = User::query()->whereKey($actor->getKey())->lockForUpdate()->firstOrFail();
            $address = $user->customerAddresses()
                ->whereKey($addressId)
                ->lockForUpdate()
                ->firstOrFail();
            $wasDefault = (bool) $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $replacement = $user->customerAddresses()->lockForUpdate()->first();
                $replacement?->forceFill(['is_default' => true])->save();
            }
            $defaultAddressIdAfter = $user->customerAddresses()
                ->whereNotNull('is_default')
                ->value('id');

            $this->auditLogger->record(
                $user,
                'customers.address.deleted',
                $user,
                [
                    'address_id' => $address->getKey(),
                    'was_default' => $wasDefault,
                ],
                [
                    'default_address_id' => $defaultAddressIdAfter,
                ],
                __('Customer deleted a delivery address.'),
            );
        });
    }

    private function clearDefault(User $user, ?int $exceptAddressId = null): void
    {
        $query = $user->customerAddresses()->whereNotNull('is_default');

        if ($exceptAddressId !== null) {
            $query->where('id', '<>', $exceptAddressId);
        }

        $query->update([
            'is_default' => null,
            'updated_at' => now(),
        ]);
    }
}
