<?php

namespace App\Services\Fulfillment;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AssignShipment
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(User $actor, int $shipmentId, int $deliveryAgentId, string $reason): void
    {
        $reason = trim($reason);

        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => __('An assignment reason of up to 1000 characters is required.'),
            ]);
        }

        if (! $actor->is_active || ! $actor->staffProfile()->exists()) {
            throw new AuthorizationException('An active staff account is required.');
        }

        Gate::forUser($actor)->authorize('fulfillment.shipments.assign');

        DB::transaction(function () use ($actor, $shipmentId, $deliveryAgentId, $reason): void {
            $shipment = Shipment::query()->lockForUpdate()->findOrFail($shipmentId);
            $order = Order::query()->lockForUpdate()->findOrFail($shipment->order_id);

            if (
                $order->status !== 'placed'
                || ! in_array($shipment->status, ['unassigned', 'assigned', 'failed'], true)
            ) {
                throw ValidationException::withMessages([
                    'shipment' => __('This shipment cannot be assigned in its current state.'),
                ]);
            }

            $deliveryAgent = User::query()
                ->with(['staffProfile', 'permissions', 'roles.permissions'])
                ->lockForUpdate()
                ->findOrFail($deliveryAgentId);

            if (
                ! $deliveryAgent->is_active
                || $deliveryAgent->staffProfile === null
                || ! $deliveryAgent->can('fulfillment.shipments.update')
            ) {
                throw ValidationException::withMessages([
                    'delivery_agent_id' => __('Select an active staff member authorized to update assigned shipments.'),
                ]);
            }

            $shipmentBefore = [
                'status' => $shipment->status,
                'delivery_agent_id' => $shipment->delivery_agent_id,
            ];
            $fulfillmentBefore = $order->fulfillment_status;
            $shipment->delivery_agent_id = $deliveryAgent->getKey();
            $shipment->assigned_by = $actor->getKey();
            $shipment->status = 'assigned';
            $shipment->assigned_at = now();
            $shipment->save();
            $order->fulfillment_status = 'assigned';
            $order->save();

            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->getKey(),
                'actor_id' => $actor->getKey(),
                'event_type' => 'assigned',
                'from_status' => $shipmentBefore['status'],
                'to_status' => 'assigned',
                'from_delivery_agent_id' => $shipmentBefore['delivery_agent_id'],
                'to_delivery_agent_id' => $deliveryAgent->getKey(),
                'reason' => $reason,
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor->getKey(),
                'state_type' => 'fulfillment',
                'from_status' => $fulfillmentBefore,
                'to_status' => 'assigned',
                'reason' => $reason,
            ]);
            $this->auditLogger->record(
                $actor,
                'fulfillment.shipment.assigned',
                $shipment,
                $shipmentBefore,
                [
                    'status' => $shipment->status,
                    'delivery_agent_id' => $shipment->delivery_agent_id,
                    'order_number' => $order->order_number,
                ],
                $reason,
            );
        });
    }
}
