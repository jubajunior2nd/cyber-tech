<?php

namespace Tests\Feature\Catalog;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\User;
use Database\Seeders\IdentityAccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductMediaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(IdentityAccessSeeder::class);
        Storage::fake('public');
    }

    public function test_product_manager_can_upload_and_audit_an_image_that_renders_on_the_storefront(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager, 'Published image product', 'active');
        $product->variants()->create([
            'sku' => 'IMAGE-01',
            'price' => '25.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->post(route('catalog.products.media.store', $product), [
                'image' => $this->fakePng('customer-file.png'),
                'alt_text' => 'A bright product image',
                'reason' => 'Add the main product photograph.',
            ])
            ->assertRedirect(route('catalog.products.edit', $product));

        $media = ProductMedia::query()->sole();

        $this->assertStringStartsWith("products/{$product->id}/", $media->path);
        $this->assertStringNotContainsString('customer-file.png', $media->path);
        Storage::disk('public')->assertExists($media->path);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'catalog.product_media.created',
            'subject_id' => (string) $media->id,
            'reason' => 'Add the main product photograph.',
        ]);

        $this->get(route('catalog.products.edit', $product))
            ->assertOk()
            ->assertSee('Product images')
            ->assertSee('A bright product image');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('alt="A bright product image"', false);

        $this->get(route('storefront.products.show', $product->slug))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($media->path), false)
            ->assertSee('alt="A bright product image"', false);
    }

    public function test_non_image_uploads_are_rejected_without_writing_a_file_or_media_record(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager);

        $this->actingAs($manager)
            ->post(route('catalog.products.media.store', $product), [
                'image' => UploadedFile::fake()->create('payload.txt', 10, 'text/plain'),
                'alt_text' => 'A product image',
                'reason' => 'Attempt an invalid upload.',
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('product_media', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_catalog_view_permission_alone_cannot_upload_or_delete_images(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager);
        $media = $product->media()->create([
            'created_by' => $manager->id,
            'disk' => 'public',
            'path' => 'products/'.$product->id.'/existing.png',
            'alt_text' => 'Existing image',
            'sort_order' => 0,
        ]);
        Storage::disk('public')->put($media->path, 'image fixture');

        $viewer = User::factory()->create();
        $viewer->staffProfile()->create();
        $viewer->givePermissionTo('catalog.products.view');

        $this->actingAs($viewer)
            ->post(route('catalog.products.media.store', $product), [
                'image' => $this->fakePng('new.png'),
                'alt_text' => 'New image',
                'reason' => 'Unauthorized upload.',
            ])
            ->assertForbidden();

        $this->delete(route('catalog.products.media.destroy', [$product, $media]), [
            'reason' => 'Unauthorized deletion.',
        ])->assertForbidden();

        $this->assertDatabaseCount('product_media', 1);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_media_cannot_be_deleted_through_another_products_route(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager, 'First product');
        $otherProduct = $this->makeProduct($manager, 'Second product');
        $media = $otherProduct->media()->create([
            'created_by' => $manager->id,
            'disk' => 'public',
            'path' => 'products/'.$otherProduct->id.'/existing.png',
            'alt_text' => 'Other product image',
            'sort_order' => 0,
        ]);
        Storage::disk('public')->put($media->path, 'image fixture');

        $this->actingAs($manager)
            ->delete(route('catalog.products.media.destroy', [$product, $media]), [
                'reason' => 'Attempt cross-product deletion.',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('product_media', ['id' => $media->id]);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_product_manager_can_delete_and_audit_its_image(): void
    {
        $manager = $this->makeProductManager();
        $product = $this->makeProduct($manager);
        $media = $product->media()->create([
            'created_by' => $manager->id,
            'disk' => 'public',
            'path' => 'products/'.$product->id.'/existing.png',
            'alt_text' => 'Product image',
            'sort_order' => 0,
        ]);
        Storage::disk('public')->put($media->path, 'image fixture');

        $this->actingAs($manager)
            ->delete(route('catalog.products.media.destroy', [$product, $media]), [
                'reason' => 'Remove the outdated image.',
            ])
            ->assertRedirect(route('catalog.products.edit', $product));

        $this->assertDatabaseMissing('product_media', ['id' => $media->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'catalog.product_media.deleted',
            'subject_id' => (string) $media->id,
            'reason' => 'Remove the outdated image.',
        ]);
        Storage::disk('public')->assertMissing($media->path);
    }

    private function makeProductManager(): User
    {
        $manager = User::factory()->create();
        $manager->staffProfile()->create();
        $manager->assignRole('product-manager');

        return $manager;
    }

    private function makeProduct(User $actor, string $name = 'Test product', string $status = 'draft'): Product
    {
        return Product::query()->create([
            'name' => $name,
            'slug' => str($name)->slug().'-fixture',
            'status' => $status,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    private function fakePng(string $name): UploadedFile
    {
        $contents = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lfoAAAAASUVORK5CYII=',
            true,
        );

        if (! is_string($contents)) {
            throw new \LogicException('The embedded PNG fixture is invalid.');
        }

        return UploadedFile::fake()->createWithContent($name, $contents);
    }
}
