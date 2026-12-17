<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\AddCartItemRequest;
use App\Http\Requests\Checkout\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Services\Checkout\CartService;
use App\Support\Money;
use App\Support\ShopCurrency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, CartService $cartService): View
    {
        $cart = $cartService->current($request);
        $lines = $cart?->items->map(function (CartItem $item): array {
            $variant = $item->variant;
            $product = $variant?->product;
            $stock = $variant?->inventoryStocks->first();
            $available = $product?->status === 'active'
                && $variant->is_active
                && $stock !== null
                && ($stock->quantity - $stock->reserved_quantity) >= $item->quantity;

            return [
                'item' => $item,
                'product' => $product,
                'variant' => $variant,
                'line_total' => Money::format(Money::multiplyDecimal($variant->price, $item->quantity)),
                'available' => $available,
            ];
        }) ?? collect();

        $subtotal = $lines->sum(fn (array $line): int => Money::multiplyDecimal(
            $line['variant']->price,
            $line['item']->quantity,
        ));

        return view('checkout.cart', [
            'lines' => $lines,
            'subtotal' => Money::format($subtotal),
            'currency' => ShopCurrency::code(),
        ]);
    }

    public function store(AddCartItemRequest $request, CartService $cartService): RedirectResponse
    {
        $data = $request->validated();
        $cartService->add($request, (int) $data['variant_id'], (int) $data['quantity']);

        return redirect()->route('cart.index')->with('status', __('Product added to your cart.'));
    }

    public function update(
        UpdateCartItemRequest $request,
        int $item,
        CartService $cartService,
    ): RedirectResponse {
        $cartService->update($request, $item, (int) $request->validated('quantity'));

        return redirect()->route('cart.index')->with('status', __('Cart updated.'));
    }

    public function destroy(Request $request, int $item, CartService $cartService): RedirectResponse
    {
        $cartService->remove($request, $item);

        return redirect()->route('cart.index')->with('status', __('Product removed from your cart.'));
    }
}
