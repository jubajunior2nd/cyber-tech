<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ShipmentEvent;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use App\Services\Inventory\UpdateInventoryReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CancelCodOrder
{
    public function __construct(
        private readonly UpdateInventoryReservation $updateReservation,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(int $orderId, User $actor, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A cancellation reason of up to 1000 characters is required.'),
            ]);
        }

        Gate::forUser($actor)->authorize('orders.cancel');

        DB::transaction(function () use ($orderId, $actor, $reason): void {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            if (
                $order->status !== 'placed'
                || ! in_array($order->fulfillment_status, ['unassigned', 'assigned'], true)
            ) {
                throw ValidationException::withMessages([
                    'order' => __('This order can no longer be cancelled.'),
                ]);
            }

            $shipment = $order->shipment()->lockForUpdate()->firstOrFail();
            $beforeStatus = $order->status;
            $beforeFulfillmentStatus = $order->fulfillment_status;

            foreach ($order->items()->with('reservation')->get() as $item) {
                $reservation = $item->reservation;

                if ($reservation?->status === 'active') {
                    $this->updateReservation->release(
                        (int) $reservation->getKey(),
                        $actor,
                        __('Reservation released for cancelled order :order.', ['order' => $order->order_number]),
                    );
                }
            }

            $shipmentBefore = [
                'status' => $shipment->status,
                'delivery_agent_id' => $shipment->delivery_agent_id,
            ];
            $shipment->status = 'cancelled';
            $shipment->save();
            $order->status = 'cancelled';
            $order->fulfillment_status = 'cancelled';
            $order->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor->getKey(),
                'state_type' => 'order',
                'from_status' => $beforeStatus,
                'to_status' => 'cancelled',
                'reason' => $reason,
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor->getKey(),
                'state_type' => 'fulfillment',
                'from_status' => $beforeFulfillmentStatus,
                'to_status' => 'cancelled',
                'reason' => $reason,
            ]);
            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->getKey(),
                'actor_id' => $actor->getKey(),
                'event_type' => 'cancelled',
                'from_status' => $shipmentBefore['status'],
                'to_status' => 'cancelled',
                'from_delivery_agent_id' => $shipmentBefore['delivery_agent_id'],
                'reason' => $reason,
            ]);
            $this->auditLogger->record(
                $actor,
                'orders.cancelled',
                $order,
                ['status' => $beforeStatus, 'fulfillment_status' => $beforeFulfillmentStatus],
                ['status' => $order->status, 'fulfillment_status' => $order->fulfillment_status],
                $reason,
            );
        });
    }
}
