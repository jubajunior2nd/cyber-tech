<?php

namespace Tests\Feature\Checkout;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CheckoutShippingSetting;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaxCategory;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_cart_uses_catalog_price_and_rejects_submitted_price_fields(): void
    {
        $variant = $this->makeSellableVariant();

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
            'price' => '0.01',
        ])->assertSessionHasErrors('price');

        $this->assertDatabaseCount('carts', 0);

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', Cart::query()->sole()->guest_token_hash);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('115.00')
            ->assertSee('230.00');
    }

    public function test_database_rejects_negative_catalog_prices(): void
    {
        $variant = $this->makeSellableVariant();

        $this->expectException(QueryException::class);

        $variant->update(['price' => '-1.00']);
    }

    public function test_signed_in_customer_cannot_modify_another_users_cart_item(): void
    {
        $variant = $this->makeSellableVariant();
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();

        $this->actingAs($customerA)
            ->post(route('cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $item = CartItem::query()->sole();

        $this->actingAs($customerB)
            ->delete(route('cart.items.destroy', $item->id))
            ->assertNotFound();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 1]);
        $this->assertDatabaseCount('carts', 1);
    }

    public function test_checkout_quote_uses_current_prices_and_tax_inclusive_rounding(): void
    {
        $variant = $this->makeSellableVariant();
        $this->configureShipping(taxInclusive: false);

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        $response = $this->post(route('checkout.validate'), $this->checkoutDetails() + [
            'client_total' => '0.01',
        ])
            ->assertOk()
            ->assertSee('BDT 241.00')
            ->assertSee('BDT 30.00')
            ->assertSee('BDT 1.00')
            ->assertSee('Place COD order');

        $this->assertDatabaseCount('orders', 0);

        $response->assertDontSee('BDT 0.01');
    }

    public function test_checkout_quote_does_not_add_tax_to_a_vat_inclusive_shipping_fee(): void
    {
        $variant = $this->makeSellableVariant();
        $this->configureShipping(taxInclusive: true);

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('checkout.validate'), $this->checkoutDetails())
            ->assertOk()
            ->assertSee('BDT 240.00')
            ->assertSee('BDT 0.91');
    }

    public function test_checkout_is_blocked_until_shipping_and_product_tax_are_configured(): void
    {
        $variant = $this->makeSellableVariant();

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post(route('checkout.validate'), $this->checkoutDetails())
            ->assertRedirect()
            ->assertSessionHasErrors('checkout');

        $this->assertSame([], session('_old_input', []));
    }

    public function test_invalid_checkout_contact_input_is_not_flashed_back_to_session(): void
    {
        $details = $this->checkoutDetails();
        $details['phone'] = 'not-a-phone-number';

        $this->post(route('checkout.validate'), $details)
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('phone');

        $this->assertSame([], session('_old_input', []));
    }

    public function test_signed_in_checkout_prefills_the_customers_default_saved_address(): void
    {
        $variant = $this->makeSellableVariant();
        $customer = User::factory()->create();
        $customer->customerAddresses()->create([
            'label' => 'Home',
            'recipient_name' => 'Saved Recipient',
            'recipient_phone' => '01712345678',
            'recipient_email' => 'saved@example.test',
            'division' => 'Dhaka',
            'address_line1' => '12 Saved Road',
            'address_line2' => 'Apartment 4',
            'district' => 'Dhaka',
            'city' => 'Dhanmondi',
            'postal_code' => '1200',
            'country_code' => 'BD',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Saved Recipient')
            ->assertSee($customer->email)
            ->assertSee('01712345678')
            ->assertSee('12 Saved Road')
            ->assertSee('Prefilled from saved address: Home');
    }

    public function test_checkout_does_not_allow_selecting_another_customers_saved_address(): void
    {
        $variant = $this->makeSellableVariant();
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $foreignAddress = $otherCustomer->customerAddresses()->create([
            'label' => 'Private',
            'recipient_name' => 'Private Recipient',
            'recipient_phone' => '01712345679',
            'recipient_email' => 'private@example.test',
            'division' => 'Dhaka',
            'address_line1' => 'Private Address',
            'district' => 'Dhaka',
            'city' => 'Dhanmondi',
            'country_code' => 'BD',
            'is_default' => true,
        ]);

        $this->actingAs($customer)
            ->post(route('cart.items.store'), [
                'variant_id' => $variant->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('cart.index'));

        $this->get(route('checkout.show', ['address' => $foreignAddress->id]))
            ->assertNotFound();
    }

    public function test_checkout_quote_rechecks_inventory_availability(): void
    {
        $variant = $this->makeSellableVariant(available: 1);
        $this->configureShipping(taxInclusive: true);

        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertRedirect();

        $this->post(route('checkout.validate'), $this->checkoutDetails())
            ->assertRedirect()
            ->assertSessionHasErrors('cart');
    }

    public function test_shipping_configuration_is_permission_gated_and_audited(): void
    {
        $admin = User::factory()->create();
        $admin->staffProfile()->create();
        $admin->givePermissionTo('checkout.settings.manage');

        $this->actingAs($admin)
            ->put(route('admin.checkout.settings.update'), [
                'flat_rate' => '-0.01',
                'delivery_estimate' => '2-5 business days',
                'tax_rate' => '100.01',
                'tax_inclusive' => '0',
                'reason' => 'Attempt invalid shipping rates.',
            ])
            ->assertSessionHasErrors(['flat_rate', 'tax_rate']);

        $this->assertDatabaseCount('checkout_shipping_settings', 0);

        $this->actingAs($admin)
            ->put(route('admin.checkout.settings.update'), [
                'flat_rate' => '10.00',
                'delivery_estimate' => '2-5 business days',
                'tax_rate' => '10.00',
                'tax_inclusive' => '0',
                'country_code' => 'US',
                'reason' => 'Initial approved shipping policy.',
            ])
            ->assertRedirect(route('admin.checkout.settings.edit'));

        $this->assertDatabaseHas('checkout_shipping_settings', [
            'setting_key' => CheckoutShippingSetting::KEY,
            'country_code' => 'BD',
            'flat_rate' => '10.00',
            'tax_rate' => '10.00',
            'tax_inclusive' => 0,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'checkout.shipping-settings.updated',
            'actor_id' => $admin->id,
            'reason' => 'Initial approved shipping policy.',
        ]);
        $this->get(route('admin.checkout.settings.edit'))->assertOk();
    }

    public function test_tax_assignment_requires_its_explicit_catalog_permission(): void
    {
        $manager = User::factory()->create();
        $manager->staffProfile()->create();
        $manager->givePermissionTo(['catalog.products.update']);
        $category = Category::query()->create([
            'name' => 'Checkout products',
            'slug' => 'checkout-products',
            'is_active' => true,
        ]);
        $taxCategory = TaxCategory::query()->create([
            'code' => 'standard-vat',
            'name' => 'Standard VAT',
            'rate' => '15.00',
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'name' => 'Unassigned product',
            'slug' => 'unassigned-product',
            'status' => 'draft',
        ]);
        $product->categories()->attach($category);

        $this->actingAs($manager)
            ->put(route('catalog.products.update', $product), [
                'name' => 'Unassigned product',
                'category_ids' => [$category->id],
                'status' => 'draft',
                'tax_category_id' => $taxCategory->id,
                'reason' => 'Attempt without the explicit VAT assignment permission.',
            ])
            ->assertSessionHasErrors('tax_category_id');

        $this->assertNull($product->fresh()->tax_category_id);
    }

    public function test_authorized_product_manager_can_assign_a_vat_category(): void
    {
        $manager = User::factory()->create();
        $manager->staffProfile()->create();
        $manager->givePermissionTo(['catalog.products.update', 'catalog.tax.assign']);
        $category = Category::query()->create([
            'name' => 'Authorized checkout products',
            'slug' => 'authorized-checkout-products',
            'is_active' => true,
        ]);
        $taxCategory = TaxCategory::query()->create([
            'code' => 'zero-vat',
            'name' => 'Zero VAT',
            'rate' => '0.00',
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'name' => 'Authorized product',
            'slug' => 'authorized-product',
            'status' => 'draft',
        ]);

        $this->actingAs($manager)
            ->put(route('catalog.products.update', $product), [
                'name' => 'Authorized product',
                'category_ids' => [$category->id],
                'status' => 'draft',
                'tax_category_id' => $taxCategory->id,
                'reason' => 'Assign approved VAT category.',
            ])
            ->assertRedirect();

        $this->assertSame($taxCategory->id, $product->fresh()->tax_category_id);
    }

    public function test_tax_category_changes_are_permission_gated_and_audited(): void
    {
        $admin = User::factory()->create();
        $admin->staffProfile()->create();
        $admin->givePermissionTo('checkout.tax.manage');

        $this->actingAs($admin)
            ->post(route('admin.checkout.tax-categories.store'), [
                'code' => 'reduced-vat',
                'name' => 'Reduced VAT',
                'rate' => '5.00',
                'is_active' => '1',
                'reason' => 'Configure approved tax category.',
            ])
            ->assertRedirect();

        $category = TaxCategory::query()->sole();
        $this->assertSame('5.00', $category->rate);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'checkout.tax-category.created',
            'actor_id' => $admin->id,
            'reason' => 'Configure approved tax category.',
        ]);
        $this->get(route('admin.checkout.tax-categories.edit', $category))->assertOk();
    }

    /**
     * @return array<string, string>
     */
    private function checkoutDetails(): array
    {
        return [
            'name' => 'Test Customer',
            'email' => 'customer@example.test',
            'phone' => '01700000000',
            'address_line1' => '1 Example Road',
            'district' => 'Dhaka',
            'city' => 'Dhaka',
        ];
    }

    private function makeSellableVariant(int $available = 10): ProductVariant
    {
        $taxCategory = TaxCategory::query()->create([
            'code' => 'standard-vat',
            'name' => 'Standard VAT',
            'rate' => '15.00',
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'name' => 'Checkout test product',
            'slug' => 'checkout-test-product',
            'status' => 'active',
            'tax_category_id' => $taxCategory->id,
        ]);
        $variant = $product->variants()->create([
            'sku' => 'CHECKOUT-001',
            'price' => '115.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);
        $warehouse = Warehouse::query()->where('code', Warehouse::MAIN_CODE)->sole();
        InventoryStock::query()->create([
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => $available,
            'reserved_quantity' => 0,
        ]);

        return $variant;
    }

    private function configureShipping(bool $taxInclusive): void
    {
        CheckoutShippingSetting::query()->create([
            'setting_key' => CheckoutShippingSetting::KEY,
            'country_code' => 'BD',
            'flat_rate' => '10.00',
            'delivery_estimate' => '2-5 business days',
            'tax_rate' => '10.00',
            'tax_inclusive' => $taxInclusive,
        ]);
    }
}
