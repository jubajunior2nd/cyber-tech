<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\CheckoutShippingSetting;
use App\Models\TaxCategory;
use App\Models\Warehouse;
use App\Support\Money;
use App\Support\ShopCurrency;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutQuoteService
{
    public function __construct(private readonly CartService $cartService) {}

    public function configurationComplete(?Cart $cart): bool
    {
        if ($this->configuredSettings() === null || $cart === null || $cart->items->isEmpty()) {
            return false;
        }

        foreach ($cart->items as $item) {
            $category = $item->variant->product?->taxCategory;

            if (! $category instanceof TaxCategory || ! $category->is_active) {
                return false;
            }
        }

        return true;
    }

    /**
     * Contact and address data is not saved to customer or order records during quote validation.
     *
     * @return array{
     *     currency: string,
     *     lines: list<array{
     *         variant_id: int,
     *         product: string,
     *         sku: string,
     *         quantity: int,
     *         unit_price: string,
     *         total: string,
     *         included_tax: string,
     *         tax_category_code: string,
     *         tax_category_name: string,
     *         tax_rate: string
     *     }>,
     *     product_subtotal: string,
     *     product_tax: string,
     *     shipping: string,
     *     shipping_tax: string,
     *     shipping_tax_rate: string,
     *     shipping_tax_inclusive: bool,
     *     tax_total: string,
     *     grand_total: string,
     *     delivery_estimate: string
     * }
     */
    public function quote(Request $request): array
    {
        $cart = $this->cartService->current($request);

        if ($cart === null || $cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => __('Your cart is empty. Add a product before validating checkout.'),
            ]);
        }

        return $this->quoteForCart($cart);
    }

    /**
     * @return array{
     *     currency: string,
     *     lines: list<array{
     *         variant_id: int,
     *         product: string,
     *         sku: string,
     *         quantity: int,
     *         unit_price: string,
     *         total: string,
     *         included_tax: string,
     *         tax_category_code: string,
     *         tax_category_name: string,
     *         tax_rate: string
     *     }>,
     *     product_subtotal: string,
     *     product_tax: string,
     *     shipping: string,
     *     shipping_tax: string,
     *     shipping_tax_rate: string,
     *     shipping_tax_inclusive: bool,
     *     tax_total: string,
     *     grand_total: string,
     *     delivery_estimate: string
     * }
     */
    public function quoteForCart(Cart $cart): array
    {
        if ($cart->items->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => __('Your cart is empty. Add a product before validating checkout.'),
            ]);
        }

        $configuration = $this->configuredSettings();

        if (
            $configuration === null
            || ! $this->productsConfigured($cart)
        ) {
            throw ValidationException::withMessages([
                'checkout' => __('Checkout is not configured yet. Please try again later.'),
            ]);
        }

        $subtotal = 0;
        $productTax = 0;
        $lines = [];
        $warehouseId = Warehouse::query()->where('code', Warehouse::MAIN_CODE)->value('id');
        $currency = ShopCurrency::code();

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $product = $variant->product;
            $category = $product?->taxCategory;
            $stock = $variant->inventoryStocks->first();

            if (
                ! $variant->is_active
                || $product === null
                || $product->status !== 'active'
                || $variant->currency !== $currency
                || $category === null
                || ! $category->is_active
            ) {
                throw ValidationException::withMessages([
                    'cart' => __('One or more cart products are no longer available for checkout.'),
                ]);
            }

            if (
                $warehouseId === null
                || $stock === null
                || ($stock->quantity - $stock->reserved_quantity) < $item->quantity
            ) {
                throw ValidationException::withMessages([
                    'cart' => __('Stock availability changed for :product. Update your cart and try again.', [
                        'product' => $product->name,
                    ]),
                ]);
            }

            $lineTotal = Money::multiplyDecimal($variant->price, $item->quantity);
            $lineTax = Money::taxIncluded($lineTotal, $category->rate);
            $subtotal += $lineTotal;
            $productTax += $lineTax;
            $lines[] = [
                'variant_id' => (int) $variant->getKey(),
                'product' => $product->name,
                'sku' => $variant->sku,
                'quantity' => $item->quantity,
                'unit_price' => $variant->price,
                'total' => Money::format($lineTotal),
                'included_tax' => Money::format($lineTax),
                'tax_category_code' => $category->code,
                'tax_category_name' => $category->name,
                'tax_rate' => $category->rate,
            ];
        }

        $shipping = Money::toMinorUnits($configuration['flat_rate']);
        $shippingTax = $configuration['tax_inclusive']
            ? Money::taxIncluded($shipping, $configuration['tax_rate'])
            : Money::taxAdded($shipping, $configuration['tax_rate']);
        $grandTotal = $subtotal + $shipping + ($configuration['tax_inclusive'] ? 0 : $shippingTax);

        return [
            'currency' => $currency,
            'lines' => $lines,
            'product_subtotal' => Money::format($subtotal),
            'product_tax' => Money::format($productTax),
            'shipping' => Money::format($shipping),
            'shipping_tax' => Money::format($shippingTax),
            'shipping_tax_rate' => $configuration['tax_rate'],
            'shipping_tax_inclusive' => $configuration['tax_inclusive'],
            'tax_total' => Money::format($productTax + $shippingTax),
            'grand_total' => Money::format($grandTotal),
            'delivery_estimate' => $configuration['delivery_estimate'],
        ];
    }

    /**
     * @return array{flat_rate: numeric-string, delivery_estimate: string, tax_rate: numeric-string, tax_inclusive: bool}|null
     */
    private function configuredSettings(): ?array
    {
        $settings = $this->settings();

        if (
            $settings->flat_rate === null
            || $settings->delivery_estimate === null
            || trim($settings->delivery_estimate) === ''
            || $settings->tax_rate === null
            || $settings->tax_inclusive === null
        ) {
            return null;
        }

        return [
            'flat_rate' => $settings->flat_rate,
            'delivery_estimate' => $settings->delivery_estimate,
            'tax_rate' => $settings->tax_rate,
            'tax_inclusive' => $settings->tax_inclusive,
        ];
    }

    private function productsConfigured(Cart $cart): bool
    {
        foreach ($cart->items as $item) {
            $category = $item->variant->product?->taxCategory;

            if (! $category instanceof TaxCategory || ! $category->is_active) {
                return false;
            }
        }

        return $cart->items->isNotEmpty();
    }

    private function settings(): CheckoutShippingSetting
    {
        return CheckoutShippingSetting::query()->firstOrCreate(
            ['setting_key' => CheckoutShippingSetting::KEY],
            ['country_code' => 'BD'],
        );
    }
}
