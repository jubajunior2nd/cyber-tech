<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\CancelCodOrderRequest;
use App\Models\Order;
use App\Services\Orders\CancelCodOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminOrderController extends Controller
{
    public function index(): View
    {
        return view('admin.orders.index', [
            'orders' => Order::query()
                ->with('shipment')
                ->latest('id')
                ->paginate(30),
        ]);
    }

    public function show(string $orderNumber): View
    {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with([
                'items',
                'statusHistory.actor',
                'shipment.deliveryAgent',
                'shipment.events.actor',
                'codCollection.collector',
                'codCollection.reconciliation.reconciler',
            ])
            ->firstOrFail();

        return view('admin.orders.show', ['order' => $order]);
    }

    public function cancel(
        CancelCodOrderRequest $request,
        string $orderNumber,
        CancelCodOrder $cancelCodOrder,
    ): RedirectResponse {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $cancelCodOrder->handle(
            (int) $order->getKey(),
            $request->user(),
            $request->validated('reason'),
        );

        return redirect()->route('admin.orders.show', ['orderNumber' => $order->order_number])
            ->with('status', __('Order cancelled and reserved stock released.'));
    }
}
