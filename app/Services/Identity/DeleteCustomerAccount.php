<?php

namespace App\Services\Identity;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DeleteCustomerAccount
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(User $actor, User $customer, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A reason of up to 1000 characters is required.'),
            ]);
        }

        $actorId = $actor->getKey();
        $customerId = $customer->getKey();

        DB::transaction(function () use ($actorId, $customerId, $reason): void {
            $actor = User::query()->lockForUpdate()->whereKey($actorId)->firstOrFail();
            $customer = User::query()->lockForUpdate()->whereKey($customerId)->firstOrFail();

            Gate::forUser($actor)->authorize('identity.customers.delete');

            if (
                ! $actor->is_active
                || ! $actor->staffProfile()->exists()
                || ($actor->can('security.mfa.required') && $actor->two_factor_confirmed_at === null)
                || $actor->is($customer)
                || $customer->staffProfile()->exists()
                || $customer->roles()->exists()
                || $customer->permissions()->exists()
            ) {
                throw new AuthorizationException('This account is not eligible for customer deletion.');
            }

            if ($customer->orders()->exists()) {
                throw ValidationException::withMessages([
                    'user' => __('Customer accounts with order history cannot be deleted.'),
                ]);
            }

            $this->auditLogger->record(
                $actor,
                'identity.customer.deleted',
                $customer,
                ['account_type' => 'customer', 'is_active' => $customer->is_active],
                null,
                $reason,
            );

            $customer->delete();
        });
    }
}
