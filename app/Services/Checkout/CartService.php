<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaxCategory;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\ShopCurrency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    private const SESSION_KEY = 'commerce.guest_cart_token';

    private const MAX_LINES = 100;

    public function current(Request $request): ?Cart
    {
        $cart = $this->ownerQuery($request)->first();

        if ($cart === null) {
            return null;
        }

        $cart->touch();

        return $this->loadCart($cart);
    }

    public function lockCurrentForCheckout(Request $request): ?Cart
    {
        $cart = $this->ownerQuery($request)->lockForUpdate()->first();

        if ($cart === null) {
            return null;
        }

        $items = $cart->items()->lockForUpdate()->get();
        $cart->setRelation('items', $items);
        $variantIds = $items->pluck('product_variant_id')->unique()->sort()->values()->all();

        if ($variantIds === []) {
            return $cart;
        }

        $variants = ProductVariant::query()
            ->whereKey($variantIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $productIds = $variants->pluck('product_id')->unique()->sort()->values()->all();

        Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->get();
        $taxCategoryIds = Product::query()
            ->whereKey($productIds)
            ->whereNotNull('tax_category_id')
            ->pluck('tax_category_id')
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($taxCategoryIds !== []) {
            TaxCategory::query()->whereKey($taxCategoryIds)->orderBy('id')->lockForUpdate()->get();
        }

        return $this->loadCart($cart);
    }

    public function add(Request $request, int $variantId, int $quantity): Cart
    {
        return DB::transaction(function () use ($request, $variantId, $quantity): Cart {
            $variant = ProductVariant::query()
                ->whereKey($variantId)
                ->where('is_active', true)
                ->where('currency', ShopCurrency::code())
                ->whereHas('product', fn (Builder $query) => $query->where('status', 'active'))
                ->firstOrFail();

            $cart = $this->lockCart($this->findOrCreate($request));
            $item = $cart->items()
                ->where('product_variant_id', $variant->getKey())
                ->lockForUpdate()
                ->first();
            $newQuantity = ($item->quantity ?? 0) + $quantity;

            if ($newQuantity > 99) {
                throw ValidationException::withMessages([
                    'quantity' => __('A cart line cannot contain more than 99 units.'),
                ]);
            }

            if ($item === null && $cart->items()->count() >= self::MAX_LINES) {
                throw ValidationException::withMessages([
                    'variant_id' => __('A cart cannot contain more than 100 different products.'),
                ]);
            }

            if ($item === null) {
                $cart->items()->create([
                    'product_variant_id' => $variant->getKey(),
                    'quantity' => $newQuantity,
                ]);
            } else {
                $item->update(['quantity' => $newQuantity]);
            }

            $cart->touch();

            return $this->loadCart($cart);
        });
    }

    public function update(Request $request, int $itemId, int $quantity): Cart
    {
        return DB::transaction(function () use ($request, $itemId, $quantity): Cart {
            $cart = $this->lockCart($this->findOrCreate($request));
            $item = $cart->items()->whereKey($itemId)->firstOrFail();
            $item->update(['quantity' => $quantity]);
            $cart->touch();

            return $this->loadCart($cart);
        });
    }

    public function remove(Request $request, int $itemId): Cart
    {
        return DB::transaction(function () use ($request, $itemId): Cart {
            $cart = $this->lockCart($this->findOrCreate($request));
            $cart->items()->whereKey($itemId)->firstOrFail()->delete();
            $cart->touch();

            return $this->loadCart($cart);
        });
    }

    private function findOrCreate(Request $request): Cart
    {
        if (($user = $request->user()) instanceof User) {
            return Cart::query()->firstOrCreate(['user_id' => $user->getKey()]);
        }

        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || strlen($token) < 32) {
            $token = Str::random(64);
            $request->session()->put(self::SESSION_KEY, $token);
        }

        return Cart::query()->firstOrCreate([
            'guest_token_hash' => hash('sha256', $token),
        ]);
    }

    private function lockCart(Cart $cart): Cart
    {
        return Cart::query()->whereKey($cart->getKey())->lockForUpdate()->firstOrFail();
    }

    /**
     * @return Builder<Cart>
     */
    private function ownerQuery(Request $request): Builder
    {
        if (($user = $request->user()) instanceof User) {
            return Cart::query()->where('user_id', $user->getKey());
        }

        $token = $request->session()->get(self::SESSION_KEY);

        if (! is_string($token) || strlen($token) < 32) {
            return Cart::query()->whereRaw('1 = 0');
        }

        return Cart::query()->where('guest_token_hash', hash('sha256', $token));
    }

    private function loadCart(Cart $cart): Cart
    {
        $warehouseId = Warehouse::query()->where('code', Warehouse::MAIN_CODE)->value('id');

        return $cart->load([
            'items.variant.product.taxCategory',
            'items.variant.inventoryStocks' => fn ($query) => $query->where('warehouse_id', $warehouseId ?? 0),
        ]);
    }
}
