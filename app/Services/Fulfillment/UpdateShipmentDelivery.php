<?php

namespace App\Services\Fulfillment;

use App\Models\CodCollection;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use App\Services\Inventory\UpdateInventoryReservation;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateShipmentDelivery
{
    public function __construct(
        private readonly UpdateInventoryReservation $updateReservation,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(
        User $actor,
        int $shipmentId,
        string $targetStatus,
        string $reason,
        ?string $codAmount,
    ): void {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('A delivery update reason of up to 1000 characters is required.'),
            ]);
        }

        if (! in_array($targetStatus, ['out_for_delivery', 'delivered', 'failed'], true)) {
            throw ValidationException::withMessages(['status' => __('The requested shipment status is invalid.')]);
        }

        DB::transaction(function () use ($actor, $shipmentId, $targetStatus, $reason, $codAmount): void {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipmentId);
            $order = Order::query()->lockForUpdate()->findOrFail($shipment->order_id);

            if (
                (int) $shipment->delivery_agent_id !== (int) $actor->getKey()
                || ! $actor->is_active
                || ! $actor->staffProfile()->exists()
                || ! $actor->can('fulfillment.shipments.update')
            ) {
                throw new AuthorizationException('Only the active assigned delivery agent may update this shipment.');
            }

            if ($order->status !== 'placed' || $order->payment_status !== 'cod_pending') {
                throw ValidationException::withMessages([
                    'shipment' => __('This order is not eligible for delivery updates.'),
                ]);
            }

            $beforeShipmentStatus = $shipment->status;
            $beforeFulfillmentStatus = $order->fulfillment_status;
            $beforePaymentStatus = $order->payment_status;
            $now = now();

            if ($targetStatus === 'out_for_delivery') {
                if ($shipment->status !== 'assigned') {
                    throw ValidationException::withMessages([
                        'status' => __('A shipment must be assigned before it can go out for delivery.'),
                    ]);
                }

                $items = $order->items()->with('reservation')->get();

                foreach ($items as $item) {
                    $reservation = $item->reservation;

                    if (
                        $reservation === null
                        || ! in_array($reservation->status, ['active', 'consumed'], true)
                        || ($reservation->status === 'active' && $reservation->expires_at->isPast())
                    ) {
                        throw ValidationException::withMessages([
                            'shipment' => __('The order inventory reservation is no longer available.'),
                        ]);
                    }
                }

                foreach ($items as $item) {
                    if ($item->reservation?->status === 'active') {
                        $this->updateReservation->consume(
                            (int) $item->reservation->getKey(),
                            $actor,
                            __('Order :order dispatched to delivery.', ['order' => $order->order_number]),
                        );
                    }
                }

                $shipment->out_for_delivery_at = $now;
            } elseif ($targetStatus === 'delivered') {
                if ($shipment->status !== 'out_for_delivery') {
                    throw ValidationException::withMessages([
                        'status' => __('Only an out-for-delivery shipment can be marked delivered.'),
                    ]);
                }

                if (! $actor->can('fulfillment.cod.collect')) {
                    throw new AuthorizationException('COD collection permission is required.');
                }

                if ($codAmount === null || Money::toMinorUnits($codAmount) !== Money::toMinorUnits($order->grand_total)) {
                    throw ValidationException::withMessages([
                        'cod_amount' => __('The collected amount must exactly match the order total.'),
                    ]);
                }

                $collection = CodCollection::query()->create([
                    'order_id' => $order->getKey(),
                    'shipment_id' => $shipment->getKey(),
                    'collected_by' => $actor->getKey(),
                    'expected_amount' => $order->grand_total,
                    'collected_amount' => Money::format(Money::toMinorUnits($codAmount)),
                    'collected_at' => $now,
                ]);
                $this->auditLogger->record(
                    $actor,
                    'fulfillment.cod.collected',
                    $collection,
                    null,
                    [
                        'order_number' => $order->order_number,
                        'expected_amount' => $order->grand_total,
                        'collected_amount' => Money::format(Money::toMinorUnits($codAmount)),
                    ],
                    $reason,
                );
                $order->payment_status = 'cod_collected';
                $this->recordOrderState(
                    $order,
                    $actor,
                    'payment',
                    $beforePaymentStatus,
                    'cod_collected',
                    __('Exact COD amount collected by the assigned delivery agent.'),
                );
                $shipment->delivered_at = $now;
            } elseif ($shipment->status !== 'out_for_delivery') {
                throw ValidationException::withMessages([
                    'status' => __('A delivery attempt must be out for delivery before it can be marked failed.'),
                ]);
            }

            $shipment->status = $targetStatus;
            $shipment->save();
            $order->fulfillment_status = $targetStatus;
            $order->save();

            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->getKey(),
                'actor_id' => $actor->getKey(),
                'event_type' => $targetStatus,
                'from_status' => $beforeShipmentStatus,
                'to_status' => $targetStatus,
                'reason' => $reason,
            ]);
            $this->recordOrderState(
                $order,
                $actor,
                'fulfillment',
                $beforeFulfillmentStatus,
                $targetStatus,
                $reason,
            );

            $this->auditLogger->record(
                $actor,
                'fulfillment.shipment.status_updated',
                $shipment,
                [
                    'status' => $beforeShipmentStatus,
                    'order_fulfillment_status' => $beforeFulfillmentStatus,
                    'order_payment_status' => $beforePaymentStatus,
                ],
                [
                    'status' => $shipment->status,
                    'order_fulfillment_status' => $order->fulfillment_status,
                    'order_payment_status' => $order->payment_status,
                    'order_number' => $order->order_number,
                ],
                $reason,
            );
        });
    }

    private function recordOrderState(
        Order $order,
        User $actor,
        string $stateType,
        ?string $from,
        string $to,
        string $reason,
    ): void {
        OrderStatusHistory::query()->create([
            'order_id' => $order->getKey(),
            'actor_id' => $actor->getKey(),
            'state_type' => $stateType,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
        ]);
    }
}
