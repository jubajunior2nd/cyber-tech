<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use App\Support\ShopCurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveProductVariant
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{sku: string, price: string, is_active: bool, options: list<array{name: string, value: string}>, reason: string}  $data
     */
    public function handle(
        User $actor,
        Product $product,
        ?ProductVariant $variant,
        array $data,
    ): ProductVariant {
        return DB::transaction(function () use ($actor, $product, $variant, $data): ProductVariant {
            $product = Product::query()->lockForUpdate()->whereKey($product->getKey())->firstOrFail();

            Gate::forUser($actor)->authorize('catalog.products.update');
            Gate::forUser($actor)->authorize('catalog.prices.update');

            if ($variant !== null) {
                $variant = $product->variants()->lockForUpdate()->whereKey($variant->getKey())->firstOrFail();
            } else {
                $variant = $product->variants()->make();
            }

            $before = $variant->exists ? $this->snapshot($variant) : null;

            if (
                $product->status === 'active'
                && $variant->is_active
                && ! $data['is_active']
                && $product->variants()->where('is_active', true)->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'is_active' => __('Archive the product before disabling its last active variant.'),
                ]);
            }

            $variant->fill([
                'sku' => $data['sku'],
                'price' => $data['price'],
                'currency' => $this->currency(),
                'is_active' => $data['is_active'],
            ]);
            $variant->save();

            $variant->options()->delete();
            $variant->options()->createMany(
                collect($data['options'])
                    ->map(fn (array $option): array => [
                        'name' => Str::lower(trim($option['name'])),
                        'value' => trim($option['value']),
                    ])
                    ->all(),
            );

            $variant->load('options');
            $this->auditLogger->record(
                $actor,
                $before === null ? 'catalog.product_variant.created' : 'catalog.product_variant.updated',
                $variant,
                $before,
                $this->snapshot($variant),
                $data['reason'],
            );

            return $variant;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(ProductVariant $variant): array
    {
        $variant->loadMissing('options');

        return [
            'sku' => $variant->sku,
            'price' => $variant->price,
            'currency' => $variant->currency,
            'is_active' => $variant->is_active,
            'options' => $variant->options
                ->map(fn ($option): array => ['name' => $option->name, 'value' => $option->value])
                ->all(),
        ];
    }

    private function currency(): string
    {
        $currency = ShopCurrency::code();

        if (ProductVariant::query()->where('currency', '!=', $currency)->exists()) {
            throw new \LogicException('The configured currency differs from existing catalog prices.');
        }

        return $currency;
    }
}
