<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Orders\GuestOrderLookupRequest;
use App\Models\Order;
use App\Services\Orders\GuestOrderAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrdersController extends Controller
{
    public function index(Request $request): View
    {
        return view('orders.index', [
            'orders' => Order::query()
                ->where('user_id', $request->user()->getKey())
                ->with('shipment')
                ->latest('id')
                ->paginate(20),
        ]);
    }

    public function show(
        Request $request,
        string $orderNumber,
        GuestOrderAccess $guestOrderAccess,
    ): View {
        $order = Order::query()
            ->where('order_number', $orderNumber)
            ->with([
                'items',
                'statusHistory',
                'shipment.events',
                'codCollection.reconciliation',
            ])
            ->firstOrFail();
        $user = $request->user();

        abort_unless(
            ($user !== null && (int) $order->user_id === (int) $user->getKey())
                || $guestOrderAccess->allows($request, $order),
            404,
        );

        return view('orders.show', [
            'order' => $order,
            'guestLookupToken' => $request->session()->pull('guest_lookup_token.'.$order->getKey()),
        ]);
    }

    public function lookupForm(): View
    {
        return view('orders.lookup');
    }

    public function lookup(
        GuestOrderLookupRequest $request,
        GuestOrderAccess $guestOrderAccess,
    ): RedirectResponse {
        $tokenHash = hash('sha256', $request->validated('token'));
        $order = Order::query()->where('guest_lookup_token_hash', $tokenHash)->first();

        if ($order === null || ! $guestOrderAccess->consume($request, $order)) {
            return redirect()->route('orders.lookup')
                ->withErrors(['token' => __('The order lookup details could not be verified.')]);
        }

        return redirect()->route('orders.show', ['orderNumber' => $order->order_number]);
    }
}
