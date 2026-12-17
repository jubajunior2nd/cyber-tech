<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CheckoutShippingSetting;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaxCategory;
use App\Models\Warehouse;
use App\Services\Identity\AuditLogger;
use App\Support\ShopCurrency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class PreviewCatalogSeeder extends Seeder
{
    public function run(AuditLogger $auditLogger): void
    {
        if (! app()->environment('local')) {
            throw new LogicException('Preview catalog data may only be seeded in the local environment.');
        }

        $taxCategory = TaxCategory::query()->firstOrCreate(
            ['code' => 'preview-standard-vat'],
            [
                'name' => 'Preview standard VAT (fictional 15%)',
                'rate' => '15.00',
                'is_active' => true,
            ],
        );
        $this->seedShippingSettings();
        $warehouse = Warehouse::query()->firstOrCreate(
            ['code' => Warehouse::MAIN_CODE],
            ['name' => 'Main Warehouse', 'is_active' => true],
        );

        $categoryIds = [];

        foreach ([
            'preview-peripherals' => 'Preview Peripherals',
            'preview-accessories' => 'Preview Accessories',
            'preview-audio' => 'Preview Audio',
            'preview-home-office' => 'Preview Home Office',
        ] as $slug => $name) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => 'Fictional catalog category for local preview.', 'is_active' => true],
            );
            $categoryIds[$slug] = $category->getKey();
        }

        $brand = Brand::query()->updateOrCreate(
            ['slug' => 'local-preview-brand'],
            ['name' => 'Local Preview Brand', 'is_active' => true],
        );

        $products = [
            [
                'slug' => 'preview-wireless-keyboard',
                'name' => 'Preview: Wireless Keyboard',
                'description' => 'Fictional sample listing for the local storefront preview. This is not a real product offer.',
                'category' => 'preview-peripherals',
                'sku' => 'PREVIEW-KB-01',
                'price' => '3200.00',
                'options' => ['Connection' => 'Wireless', 'Layout' => 'US'],
            ],
            [
                'slug' => 'preview-usb-c-hub',
                'name' => 'Preview: USB-C Hub',
                'description' => 'Fictional sample listing for the local storefront preview. This is not a real product offer.',
                'category' => 'preview-accessories',
                'sku' => 'PREVIEW-HUB-01',
                'price' => '1850.00',
                'options' => ['Ports' => '7-in-1'],
            ],
            [
                'slug' => 'preview-studio-headphones',
                'name' => 'Preview: Studio Headphones',
                'description' => 'Fictional sample listing for the local storefront preview. This is not a real product offer.',
                'category' => 'preview-audio',
                'sku' => 'PREVIEW-AUDIO-01',
                'price' => '5400.00',
                'options' => ['Color' => 'Black'],
            ],
            [
                'slug' => 'preview-desk-lamp',
                'name' => 'Preview: Desk Lamp',
                'description' => 'Fictional sample listing for the local storefront preview. This is not a real product offer.',
                'category' => 'preview-home-office',
                'sku' => 'PREVIEW-LAMP-01',
                'price' => '2100.00',
                'options' => ['Light' => 'Warm white'],
            ],
        ];

        foreach ($products as $data) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'brand_id' => $brand->getKey(),
                    'status' => 'active',
                ],
            );
            $wasRecentlyCreated = $product->wasRecentlyCreated;

            if ($product->tax_category_id === null) {
                $product->tax_category_id = $taxCategory->getKey();
                $product->save();

                if (! $wasRecentlyCreated) {
                    $auditLogger->record(
                        null,
                        'preview.catalog.tax-category-assigned',
                        $product,
                        ['tax_category_id' => null],
                        ['tax_category_id' => $taxCategory->getKey()],
                        'Local-only preview product setup with fictional VAT data.',
                    );
                }
            }

            $product->categories()->sync([$categoryIds[$data['category']]]);

            $variant = ProductVariant::query()->updateOrCreate(
                ['sku' => $data['sku']],
                [
                    'product_id' => $product->getKey(),
                    'price' => $data['price'],
                    'currency' => ShopCurrency::code(),
                    'is_active' => true,
                ],
            );

            foreach ($data['options'] as $name => $value) {
                $variant->options()->updateOrCreate(
                    ['name' => Str::lower($name)],
                    ['value' => $value],
                );
            }

            $this->seedStock($variant, $warehouse->getKey(), $auditLogger);
        }
    }

    private function seedShippingSettings(): void
    {
        $settings = CheckoutShippingSetting::query()->firstOrCreate(
            ['setting_key' => CheckoutShippingSetting::KEY],
            ['country_code' => 'BD'],
        );
        $demoValues = [];

        if ($settings->flat_rate === null) {
            $demoValues['flat_rate'] = '100.00';
        }

        if ($settings->delivery_estimate === null || trim($settings->delivery_estimate) === '') {
            $demoValues['delivery_estimate'] = 'DEMO ONLY: 2-5 business days; replace sample fee and VAT before live use.';
        }

        if ($settings->tax_rate === null) {
            $demoValues['tax_rate'] = '10.00';
        }

        if ($settings->tax_inclusive === null) {
            $demoValues['tax_inclusive'] = true;
        }

        if ($demoValues !== []) {
            $settings->fill($demoValues)->save();
        }
    }

    private function seedStock(ProductVariant $variant, int $warehouseId, AuditLogger $auditLogger): void
    {
        DB::transaction(function () use ($variant, $warehouseId, $auditLogger): void {
            $stock = InventoryStock::query()->firstOrCreate(
                [
                    'product_variant_id' => $variant->getKey(),
                    'warehouse_id' => $warehouseId,
                ],
                ['quantity' => 20, 'reserved_quantity' => 0],
            );

            if (! $stock->wasRecentlyCreated) {
                return;
            }

            $reason = 'Fictional local preview opening stock generated by PreviewCatalogSeeder.';
            $movement = InventoryMovement::query()->create([
                'inventory_stock_id' => $stock->getKey(),
                'actor_id' => null,
                'type' => 'adjustment',
                'quantity_delta' => $stock->quantity,
                'reserved_delta' => 0,
                'reason' => $reason,
            ]);

            $auditLogger->record(
                null,
                'inventory.stock.seeded',
                $movement,
                ['quantity' => 0, 'reserved_quantity' => 0, 'available_quantity' => 0],
                [
                    'quantity' => $stock->quantity,
                    'reserved_quantity' => $stock->reserved_quantity,
                    'available_quantity' => $stock->quantity - $stock->reserved_quantity,
                ],
                $reason,
            );
        });
    }
}
