<?php

namespace App\Services\Fulfillment;

use App\Models\CodCollection;
use App\Models\CodReconciliation;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReconcileCodCollection
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(User $actor, int $collectionId, string $amount, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A reconciliation reason of up to 1000 characters is required.'),
            ]);
        }

        if (! $actor->can('fulfillment.cod.reconcile')) {
            throw new AuthorizationException('COD reconciliation permission is required.');
        }

        if (! $actor->is_active || ! $actor->staffProfile()->exists()) {
            throw new AuthorizationException('An active staff account is required.');
        }

        DB::transaction(function () use ($actor, $collectionId, $amount, $reason): void {
            $collection = CodCollection::query()->lockForUpdate()->findOrFail($collectionId);
            $order = Order::query()->lockForUpdate()->findOrFail($collection->order_id);

            if (
                $order->payment_status !== 'cod_collected'
                || $collection->reconciliation()->exists()
                || Money::toMinorUnits($amount) !== Money::toMinorUnits($collection->collected_amount)
            ) {
                throw ValidationException::withMessages([
                    'amount' => __('The COD handover amount must exactly match an unreconciled collection.'),
                ]);
            }

            CodReconciliation::query()->create([
                'cod_collection_id' => $collection->getKey(),
                'reconciled_by' => $actor->getKey(),
                'expected_amount' => $collection->collected_amount,
                'reconciled_amount' => Money::format(Money::toMinorUnits($amount)),
                'reason' => $reason,
                'reconciled_at' => now(),
            ]);

            $before = $order->payment_status;
            $order->payment_status = 'paid';
            $order->save();
            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor->getKey(),
                'state_type' => 'payment',
                'from_status' => $before,
                'to_status' => 'paid',
                'reason' => $reason,
            ]);
            $this->auditLogger->record(
                $actor,
                'fulfillment.cod.reconciled',
                $collection,
                ['payment_status' => $before, 'collected_amount' => $collection->collected_amount],
                ['payment_status' => 'paid', 'reconciled_amount' => $amount],
                $reason,
            );
        });
    }
}
