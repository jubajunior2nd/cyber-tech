<?php

namespace App\Http\Controllers\Fulfillment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fulfillment\AssignShipmentRequest;
use App\Http\Requests\Fulfillment\UpdateShipmentDeliveryRequest;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Fulfillment\AssignShipment;
use App\Services\Fulfillment\UpdateShipmentDelivery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FulfillmentController extends Controller
{
    public function index(): View
    {
        $agents = User::query()
            ->where('is_active', true)
            ->whereHas('staffProfile')
            ->where(function (Builder $query): void {
                $query->whereHas('permissions', fn (Builder $permissions) => $permissions
                    ->where('name', 'fulfillment.shipments.update')
                    ->where('guard_name', 'web'))
                    ->orWhereHas('roles.permissions', fn (Builder $permissions) => $permissions
                        ->where('name', 'fulfillment.shipments.update')
                        ->where('guard_name', 'web'));
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.fulfillment.index', [
            'shipments' => Shipment::query()
                ->with(['order:id,order_number,status,fulfillment_status,grand_total,currency', 'deliveryAgent:id,name'])
                ->whereHas('order', fn (Builder $query) => $query->where('status', 'placed'))
                ->latest('id')
                ->paginate(30),
            'agents' => $agents,
        ]);
    }

    public function assign(
        AssignShipmentRequest $request,
        Shipment $shipment,
        AssignShipment $assignShipment,
    ): RedirectResponse {
        $assignShipment->handle(
            $request->user(),
            (int) $shipment->getKey(),
            (int) $request->validated('delivery_agent_id'),
            $request->validated('reason'),
        );

        return redirect()->route('admin.fulfillment.index')
            ->with('status', __('Shipment assigned.'));
    }

    public function agentIndex(Request $request): View
    {
        return view('delivery.shipments.index', [
            'shipments' => Shipment::query()
                ->where('delivery_agent_id', $request->user()->getKey())
                ->whereIn('status', ['assigned', 'out_for_delivery', 'failed'])
                ->with('order:id,order_number,fulfillment_status,currency,grand_total')
                ->latest('id')
                ->paginate(30),
        ]);
    }

    public function agentShow(Request $request, Shipment $shipment): View
    {
        $shipment = Shipment::query()
            ->whereKey($shipment->getKey())
            ->where('delivery_agent_id', $request->user()->getKey())
            ->with(['order.items', 'events'])
            ->firstOrFail();

        return view('delivery.shipments.show', ['shipment' => $shipment]);
    }

    public function update(
        UpdateShipmentDeliveryRequest $request,
        Shipment $shipment,
        UpdateShipmentDelivery $updateShipmentDelivery,
    ): RedirectResponse {
        $scopedShipment = Shipment::query()
            ->whereKey($shipment->getKey())
            ->where('delivery_agent_id', $request->user()->getKey())
            ->firstOrFail();

        $updateShipmentDelivery->handle(
            $request->user(),
            (int) $scopedShipment->getKey(),
            $request->validated('status'),
            $request->validated('reason'),
            $request->validated('cod_amount'),
        );

        return redirect()->route('delivery.shipments.show', $scopedShipment)
            ->with('status', __('Delivery update recorded.'));
    }
}
