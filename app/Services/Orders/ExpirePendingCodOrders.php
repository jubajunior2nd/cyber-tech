<?php

namespace App\Services\Orders;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\ShipmentEvent;
use App\Services\Identity\AuditLogger;
use App\Services\Inventory\UpdateInventoryReservation;
use Illuminate\Support\Facades\DB;

class ExpirePendingCodOrders
{
    public function __construct(
        private readonly UpdateInventoryReservation $updateReservation,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function run(): int
    {
        $expiredCount = 0;

        Order::query()
            ->where('status', 'placed')
            ->where('payment_status', 'cod_pending')
            ->whereIn('fulfillment_status', ['unassigned', 'assigned'])
            ->where('reservation_expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($orders) use (&$expiredCount): void {
                foreach ($orders as $order) {
                    if ($this->expire((int) $order->getKey())) {
                        $expiredCount++;
                    }
                }
            });

        return $expiredCount;
    }

    private function expire(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($orderId);

            if (
                $order->status !== 'placed'
                || $order->payment_status !== 'cod_pending'
                || ! in_array($order->fulfillment_status, ['unassigned', 'assigned'], true)
                || $order->reservation_expires_at->isFuture()
            ) {
                return false;
            }

            foreach ($order->items()->with('reservation')->get() as $item) {
                $reservation = $item->reservation;

                if ($reservation?->status === 'active') {
                    $this->updateReservation->expire((int) $reservation->getKey());
                }
            }

            $shipment = $order->shipment()->lockForUpdate()->firstOrFail();
            $beforeOrderStatus = $order->status;
            $beforeFulfillmentStatus = $order->fulfillment_status;
            $shipmentBefore = [
                'status' => $shipment->status,
                'delivery_agent_id' => $shipment->delivery_agent_id,
            ];
            $reason = __('The unpaid COD order reservation expired.');

            $order->status = 'expired';
            $order->fulfillment_status = 'cancelled';
            $order->save();
            $shipment->status = 'cancelled';
            $shipment->save();

            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'state_type' => 'order',
                'from_status' => $beforeOrderStatus,
                'to_status' => 'expired',
                'reason' => $reason,
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'state_type' => 'fulfillment',
                'from_status' => $beforeFulfillmentStatus,
                'to_status' => 'cancelled',
                'reason' => $reason,
            ]);
            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->getKey(),
                'event_type' => 'expired',
                'from_status' => $shipmentBefore['status'],
                'to_status' => 'cancelled',
                'from_delivery_agent_id' => $shipmentBefore['delivery_agent_id'],
                'reason' => $reason,
            ]);
            $this->auditLogger->record(
                null,
                'orders.cod.expired',
                $order,
                ['status' => $beforeOrderStatus, 'fulfillment_status' => $beforeFulfillmentStatus],
                ['status' => $order->status, 'fulfillment_status' => $order->fulfillment_status],
                $reason,
            );

            return true;
        });
    }
}
