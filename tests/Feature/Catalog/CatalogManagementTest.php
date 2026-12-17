<?php

namespace Tests\Feature\Catalog;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantOption;
use App\Models\User;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentityAccessSeeder::class);
    }

    public function test_product_manager_can_create_and_audit_catalog_records_with_server_controlled_currency(): void
    {
        $manager = $this->makeProductManager();

        $categoryResponse = $this->actingAs($manager)->post(route('catalog.categories.store'), [
            'name' => 'Accessories',
            'description' => 'Accessories and related products.',
            'is_active' => '1',
            'reason' => 'Initial catalog setup.',
        ]);
        $categoryResponse->assertRedirect();
        $category = Category::query()->sole();

        $brandResponse = $this->post(route('catalog.brands.store'), [
            'name' => 'Northwind',
            'is_active' => '1',
            'reason' => 'Initial catalog setup.',
        ]);
        $brandResponse->assertRedirect();
        $brand = Brand::query()->sole();

        $productResponse = $this->post(route('catalog.products.store'), [
            'name' => 'Travel Mug',
            'description' => 'Insulated stainless steel mug.',
            'brand_id' => (string) $brand->id,
            'category_ids' => [(string) $category->id],
            'status' => 'draft',
            'reason' => 'Initial product listing.',
        ]);
        $productResponse->assertRedirect();
        $product = Product::query()->sole();

        $this->post(route('catalog.products.variants.store', $product), [
            'sku' => 'MUG-BLK-01',
            'price' => '1250.50',
            'currency' => 'USD',
            'is_active' => '1',
            'options' => [
                ['name' => 'Color', 'value' => 'Black'],
                ['name' => 'Size', 'value' => '350 ml'],
            ],
            'reason' => 'Initial SKU and price.',
        ])->assertRedirect();

        $variant = ProductVariant::query()->sole();
        $this->assertSame('1250.50', $variant->price);
        $this->assertSame('BDT', $variant->currency);
        $this->assertSame(
            ['color', 'size'],
            ProductVariantOption::query()->orderBy('name')->pluck('name')->all(),
        );
        $this->assertSame(4, AuditLog::query()->count());
        $this->assertSame($manager->id, AuditLog::query()->latest('id')->value('actor_id'));

        $this->put(route('catalog.products.update', $product), [
            'name' => 'Travel Mug',
            'description' => 'Insulated stainless steel mug.',
            'brand_id' => (string) $brand->id,
            'category_ids' => [(string) $category->id],
            'status' => 'active',
            'reason' => 'Publish after setting up an active SKU.',
        ])->assertRedirect();

        $this->assertSame('active', $product->fresh()->status);
    }

    public function test_product_cannot_be_published_without_an_active_variant(): void
    {
        $manager = $this->makeProductManager();
        $category = $this->makeCategory();

        $this->actingAs($manager)
            ->post(route('catalog.products.store'), [
                'name' => 'Unpriced Product',
                'category_ids' => [$category->id],
                'status' => 'active',
                'reason' => 'Attempt to publish incomplete product.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_publishing_requires_its_explicit_permission(): void
    {
        $staff = User::factory()->create();
        $staff->staffProfile()->create();
        $staff->givePermissionTo('catalog.products.update');

        $category = $this->makeCategory();
        $product = $this->makeProduct($staff);
        $product->categories()->attach($category);
        $product->variants()->create([
            'sku' => 'PUBLISH-01',
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->actingAs($staff)
            ->put(route('catalog.products.update', $product), [
                'name' => $product->name,
                'category_ids' => [$category->id],
                'status' => 'active',
                'reason' => 'Attempt without publish permission.',
            ])
            ->assertForbidden();

        $this->assertSame('draft', $product->fresh()->status);
    }

    public function test_active_product_cannot_disable_its_last_active_variant(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager, 'Published product');
        $product->forceFill(['status' => 'active'])->save();
        $variant = $product->variants()->create([
            'sku' => 'ACTIVE-01',
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->put(route('catalog.products.variants.update', [$product, $variant]), [
                'sku' => $variant->sku,
                'price' => $variant->price,
                'is_active' => '0',
                'reason' => 'Attempt to disable the only active SKU.',
            ])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($variant->fresh()->is_active);
    }

    public function test_catalog_routes_require_staff_membership_and_permissions_not_phone_verification(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get(route('catalog.products.index'))
            ->assertForbidden();

        $manager = User::factory()->create();
        $manager->staffProfile()->create();
        $manager->assignRole('product-manager');

        $this->actingAs($manager)
            ->get(route('catalog.products.index'))
            ->assertOk();
    }

    public function test_variant_price_requires_explicit_price_permission_and_rejects_fractional_cents(): void
    {
        $manager = $this->makeProductManager();
        $product = Product::query()->create([
            'name' => 'Desk Lamp',
            'slug' => 'desk-lamp-test',
            'status' => 'draft',
            'created_by' => $manager->id,
            'updated_by' => $manager->id,
        ]);

        $limitedStaff = User::factory()->create();
        $limitedStaff->staffProfile()->create();
        $limitedStaff->givePermissionTo('catalog.products.update');

        $this->actingAs($limitedStaff)
            ->post(route('catalog.products.variants.store', $product), [
                'sku' => 'LAMP-01',
                'price' => '25.00',
                'is_active' => '1',
                'reason' => 'Unauthorized price entry.',
            ])
            ->assertForbidden();

        $this->actingAs($manager)
            ->post(route('catalog.products.variants.store', $product), [
                'sku' => 'LAMP-01',
                'price' => '25.001',
                'is_active' => '1',
                'reason' => 'Invalid fractional cents.',
            ])
            ->assertSessionHasErrors('price');

        $this->assertDatabaseCount('product_variants', 0);
    }

    public function test_product_manager_catalog_pages_render(): void
    {
        $manager = $this->makeProductManager();

        $this->actingAs($manager)
            ->get(route('catalog.products.index'))
            ->assertOk()
            ->assertSee('No products have been added yet.');

        $this->get(route('catalog.categories.index'))->assertOk();
        $this->get(route('catalog.brands.index'))->assertOk();
        $this->get(route('catalog.products.create'))->assertOk();
        $this->get(route('catalog.categories.create'))->assertOk();
        $this->get(route('catalog.brands.create'))->assertOk();

        $product = $this->makeProduct($manager);
        $variant = $product->variants()->create([
            'sku' => 'PAGE-01',
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->get(route('catalog.products.variants.index', $product))->assertOk();
        $this->get(route('catalog.products.variants.create', $product))->assertOk();
        $this->get(route('catalog.products.variants.edit', [$product, $variant]))->assertOk();
    }

    public function test_a_variant_cannot_be_reached_through_another_product_route(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager);
        $otherProduct = $this->makeProduct($manager, 'Other product');
        $variant = $otherProduct->variants()->create([
            'sku' => 'OTHER-01',
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('catalog.products.variants.edit', [$product, $variant]))
            ->assertNotFound();
    }

    private function makeProductManager(): User
    {
        $manager = User::factory()->create();
        $manager->staffProfile()->create();
        $manager->assignRole('product-manager');

        return $manager;
    }

    private function makeCategory(): Category
    {
        return Category::query()->create([
            'name' => 'Housewares',
            'slug' => 'housewares-fixture',
            'is_active' => true,
        ]);
    }

    private function makeProduct(User $actor, string $name = 'Test product'): Product
    {
        return Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug().'-fixture',
            'status' => 'draft',
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }
}
