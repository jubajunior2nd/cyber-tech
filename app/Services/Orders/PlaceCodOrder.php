<?php

namespace App\Services\Orders;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\Warehouse;
use App\Services\Checkout\CartService;
use App\Services\Checkout\CheckoutQuoteService;
use App\Services\Identity\AuditLogger;
use App\Services\Inventory\LockInventoryStock;
use App\Services\Inventory\ReserveInventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceCodOrder
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly CheckoutQuoteService $quoteService,
        private readonly LockInventoryStock $lockInventoryStock,
        private readonly ReserveInventory $reserveInventory,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     email: string,
     *     phone: string,
     *     address_line1: string,
     *     address_line2?: string|null,
     *     district: string,
     *     city: string,
     *     postal_code?: string|null,
     *     country_code: string
     * }  $details
     * @return array{order: Order, guest_lookup_token: string|null}
     */
    public function handle(Request $request, array $details): array
    {
        $actor = $request->user();
        $guestLookupToken = $actor === null ? Str::random(64) : null;

        return DB::transaction(function () use ($request, $details, $actor, $guestLookupToken): array {
            $cart = $this->cartService->lockCurrentForCheckout($request);

            if (! $cart instanceof Cart || $cart->items->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => __('Your cart is empty. Add a product before placing an order.'),
                ]);
            }

            $variantIds = $cart->items
                ->pluck('product_variant_id')
                ->unique()
                ->sort()
                ->values();

            foreach ($variantIds as $variantId) {
                $this->lockInventoryStock->forVariant((int) $variantId);
            }

            $warehouseId = Warehouse::query()
                ->where('code', Warehouse::MAIN_CODE)
                ->where('is_active', true)
                ->value('id');
            $cart->load([
                'items.variant.product.taxCategory',
                'items.variant.options',
                'items.variant.inventoryStocks' => fn ($query) => $query->where('warehouse_id', $warehouseId ?? 0),
            ]);

            $quote = $this->quoteService->quoteForCart($cart);
            $quoteLines = collect($quote['lines'])->keyBy('variant_id');
            $orderNumber = 'CT-'.strtoupper((string) Str::uuid());
            $reservationExpiresAt = now()->addHours((int) config('orders.reservation_hours', 72));

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $actor?->getKey(),
                'guest_lookup_token_hash' => $guestLookupToken === null
                    ? null
                    : hash('sha256', $guestLookupToken),
                'status' => 'placed',
                'payment_status' => 'cod_pending',
                'fulfillment_status' => 'unassigned',
                'recipient_name' => $details['name'],
                'recipient_email' => $details['email'],
                'recipient_phone' => $details['phone'],
                'address_line1' => $details['address_line1'],
                'address_line2' => $details['address_line2'] ?? null,
                'district' => $details['district'],
                'city' => $details['city'],
                'postal_code' => $details['postal_code'] ?? null,
                'country_code' => $details['country_code'],
                'currency' => $quote['currency'],
                'product_subtotal' => $quote['product_subtotal'],
                'product_tax_total' => $quote['product_tax'],
                'shipping_amount' => $quote['shipping'],
                'shipping_tax_amount' => $quote['shipping_tax'],
                'shipping_tax_rate' => $quote['shipping_tax_rate'],
                'shipping_tax_inclusive' => $quote['shipping_tax_inclusive'],
                'grand_total' => $quote['grand_total'],
                'reservation_expires_at' => $reservationExpiresAt,
            ]);

            foreach ($cart->items as $item) {
                $variant = $item->variant;
                $product = $variant->product;
                $line = $quoteLines->get((int) $variant->getKey());
                $category = $product?->taxCategory;

                if ($product === null || $category === null || ! is_array($line)) {
                    throw ValidationException::withMessages([
                        'cart' => __('One or more cart products are no longer available for checkout.'),
                    ]);
                }

                $reservation = $this->reserveInventory->handle(
                    $variant,
                    $item->quantity,
                    $reservationExpiresAt,
                    __('Stock reserved for order :order.', ['order' => $orderNumber]),
                    $actor,
                );

                $options = $variant->options
                    ->sortBy('name')
                    ->mapWithKeys(fn ($option): array => [$option->name => $option->value])
                    ->all();

                OrderItem::query()->create([
                    'order_id' => $order->getKey(),
                    'product_id' => $product->getKey(),
                    'product_variant_id' => $variant->getKey(),
                    'inventory_reservation_id' => $reservation->getKey(),
                    'product_name' => $product->name,
                    'sku' => $variant->sku,
                    'variant_options' => $options,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $item->quantity,
                    'line_total' => $line['total'],
                    'tax_category_code' => $category->code,
                    'tax_category_name' => $category->name,
                    'tax_rate' => $line['tax_rate'],
                    'included_tax' => $line['included_tax'],
                ]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor?->getKey(),
                'state_type' => 'order',
                'from_status' => null,
                'to_status' => 'placed',
                'reason' => __('COD order placed.'),
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor?->getKey(),
                'state_type' => 'payment',
                'from_status' => null,
                'to_status' => 'cod_pending',
                'reason' => __('Cash on delivery selected; no payment has been collected.'),
            ]);
            OrderStatusHistory::query()->create([
                'order_id' => $order->getKey(),
                'actor_id' => $actor?->getKey(),
                'state_type' => 'fulfillment',
                'from_status' => null,
                'to_status' => 'unassigned',
                'reason' => __('Order is awaiting internal delivery assignment.'),
            ]);

            $shipment = Shipment::query()->create([
                'order_id' => $order->getKey(),
                'status' => 'unassigned',
            ]);
            ShipmentEvent::query()->create([
                'shipment_id' => $shipment->getKey(),
                'actor_id' => $actor?->getKey(),
                'event_type' => 'created',
                'to_status' => 'unassigned',
                'reason' => __('Internal shipment created for COD order.'),
            ]);

            $this->auditLogger->record(
                $actor,
                'orders.cod.created',
                $order,
                null,
                [
                    'order_number' => $order->order_number,
                    'currency' => $order->currency,
                    'grand_total' => $order->grand_total,
                    'status' => $order->status,
                    'payment_status' => $order->payment_status,
                    'fulfillment_status' => $order->fulfillment_status,
                ],
                __('COD order placed.'),
            );

            $cart->delete();

            return [
                'order' => $order,
                'guest_lookup_token' => $guestLookupToken,
            ];
        });
    }
}
