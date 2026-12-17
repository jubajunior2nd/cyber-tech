<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\TaxCategory;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveProduct
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string, description: ?string, brand_id: ?int, category_ids: list<int>, status: string, reason: string, tax_category_id?: ?int}  $data
     */
    public function handle(User $actor, ?Product $product, array $data): Product
    {
        return DB::transaction(function () use ($actor, $product, $data): Product {
            if ($product !== null) {
                $product = Product::query()->lockForUpdate()->whereKey($product->getKey())->firstOrFail();
            } else {
                $product = new Product;
            }

            Gate::forUser($actor)->authorize($product->exists ? 'catalog.products.update' : 'catalog.products.create');

            $before = $product->exists ? $this->snapshot($product) : null;

            if ($data['status'] === 'active' && $product->status !== 'active') {
                Gate::forUser($actor)->authorize('catalog.products.publish');

                if (! $product->variants()->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages([
                        'status' => __('Add an active variant before publishing this product.'),
                    ]);
                }
            }

            $productData = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'brand_id' => $data['brand_id'],
                'status' => $data['status'],
                'updated_by' => $actor->getKey(),
            ];

            if (array_key_exists('tax_category_id', $data)) {
                $taxCategoryId = $data['tax_category_id'];

                if ($taxCategoryId !== $product->tax_category_id) {
                    Gate::forUser($actor)->authorize('catalog.tax.assign');
                }

                if (
                    $taxCategoryId !== null
                    && ! TaxCategory::query()->whereKey($taxCategoryId)->where('is_active', true)->exists()
                ) {
                    throw ValidationException::withMessages([
                        'tax_category_id' => __('Select an active tax category.'),
                    ]);
                }

                $productData['tax_category_id'] = $taxCategoryId;
            }

            $product->fill($productData);

            if (! $product->exists) {
                $product->slug = (string) Str::uuid();
                $product->created_by = $actor->getKey();
                $product->save();
                $product->slug = Str::slug($product->name).'-'.$product->getKey();
            }

            $product->save();
            $product->categories()->sync($data['category_ids']);
            $product->load(['brand', 'categories', 'variants.options']);

            $this->auditLogger->record(
                $actor,
                $before === null ? 'catalog.product.created' : 'catalog.product.updated',
                $product,
                $before,
                $this->snapshot($product),
                $data['reason'],
            );

            return $product;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Product $product): array
    {
        $product->loadMissing(['categories:id,name', 'variants.options']);

        return [
            'name' => $product->name,
            'description' => $product->description,
            'status' => $product->status,
            'brand_id' => $product->brand_id,
            'tax_category_id' => $product->tax_category_id,
            'category_ids' => $product->categories->modelKeys(),
            'variants' => $product->variants
                ->map(fn ($variant): array => [
                    'id' => $variant->getKey(),
                    'sku' => $variant->sku,
                    'price' => $variant->price,
                    'currency' => $variant->currency,
                    'is_active' => $variant->is_active,
                    'options' => $variant->options
                        ->map(fn ($option): array => ['name' => $option->name, 'value' => $option->value])
                        ->all(),
                ])
                ->all(),
        ];
    }
}
