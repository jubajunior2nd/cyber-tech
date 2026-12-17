<?php

namespace App\Services\Orders;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuestOrderAccess
{
    public function grant(Request $request, Order $order): void
    {
        $request->session()->put(
            $this->sessionKey($order),
            now()->addMinutes((int) config('orders.guest_access_minutes', 30))->timestamp,
        );
    }

    public function allows(Request $request, Order $order): bool
    {
        $expiresAt = $request->session()->get($this->sessionKey($order));

        if (! is_numeric($expiresAt) || (int) $expiresAt < now()->timestamp) {
            $request->session()->forget($this->sessionKey($order));

            return false;
        }

        return true;
    }

    public function consume(Request $request, Order $order): bool
    {
        $consumed = DB::transaction(function () use ($order): bool {
            $lockedOrder = Order::query()
                ->whereKey($order->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->guest_lookup_token_used_at !== null) {
                return false;
            }

            $lockedOrder->guest_lookup_token_used_at = now();
            $lockedOrder->save();

            return true;
        });

        if ($consumed) {
            $this->grant($request, $order);
        }

        return $consumed;
    }

    private function sessionKey(Order $order): string
    {
        return 'commerce.guest_order_access.'.$order->getKey();
    }
}
