<?php

namespace Tests\Feature\Orders;

use App\Models\CheckoutShippingSetting;
use App\Models\InventoryStock;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\TaxCategory;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->configureShipping();
    }

    public function test_guest_order_uses_server_prices_reserves_stock_and_consumes_lookup_token_once(): void
    {
        $variant = $this->makeSellableVariant();
        $this->addToCart($variant);
        $variant->update(['price' => '126.50']);

        $this->post(route('checkout.orders.store'), $this->checkoutDetails() + [
            'total' => '0.01',
        ])->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('total');

        $this->assertDatabaseCount('orders', 0);

        $response = $this->post(route('checkout.orders.store'), $this->checkoutDetails())
            ->assertRedirect();
        $order = Order::query()->sole();

        $this->assertSame('137.50', $order->grand_total);
        $this->assertSame('1.00', $order->shipping_tax_amount);
        $this->assertFalse($order->shipping_tax_inclusive);
        $this->assertNull($order->user_id);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $order->guest_lookup_token_hash);
        $this->assertSame('126.50', $order->items()->sole()->unit_price);
        $this->assertSame(1, $order->items()->sole()->quantity);
        $this->assertDatabaseHas('inventory_stocks', [
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 1,
        ]);
        $this->assertDatabaseHas('inventory_reservations', [
            'status' => 'active',
            'quantity' => 1,
        ]);

        $confirmation = $this->get($response->headers->get('Location'))
            ->assertOk()
            ->assertSee('Save your private guest order token');
        preg_match('/<code[^>]*>([A-Za-z0-9]{64})<\/code>/', $confirmation->getContent(), $matches);
        $token = $matches[1] ?? null;

        $this->assertNotNull($token);
        $this->assertSame(hash('sha256', $token), $order->guest_lookup_token_hash);
        $this->assertNotSame($token, $order->guest_lookup_token_hash);

        $this->post(route('orders.lookup.store'), ['token' => $token])
            ->assertRedirect(route('orders.show', ['orderNumber' => $order->order_number]));

        $this->assertNotNull($order->fresh()->guest_lookup_token_used_at);

        $this->post(route('orders.lookup.store'), ['token' => $token])
            ->assertRedirect(route('orders.lookup'))
            ->assertSessionHasErrors('token');
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $customerA = User::factory()->create();
        $customerB = User::factory()->create();
        $variant = $this->makeSellableVariant();

        $this->actingAs($customerA);
        $this->addToCart($variant);
        $this->post(route('checkout.orders.store'), $this->checkoutDetails())->assertRedirect();
        $order = Order::query()->sole();

        $this->actingAs($customerB)
            ->get(route('orders.show', ['orderNumber' => $order->order_number]))
            ->assertNotFound();

        $this->assertSame($customerA->id, $order->user_id);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'guest_lookup_token_hash' => null,
        ]);
    }

    public function test_order_purchase_snapshots_cannot_be_changed_after_placement(): void
    {
        $variant = $this->makeSellableVariant();
        $this->addToCart($variant);
        $this->post(route('checkout.orders.store'), $this->checkoutDetails())->assertRedirect();
        $order = Order::query()->sole();

        $this->expectException(LogicException::class);

        $order->update(['grand_total' => '0.01']);
    }

    public function test_order_placement_rechecks_stock_after_checkout_quote(): void
    {
        $variant = $this->makeSellableVariant();
        $this->addToCart($variant);
        InventoryStock::query()
            ->where('product_variant_id', $variant->id)
            ->update(['quantity' => 0]);

        $this->post(route('checkout.orders.store'), $this->checkoutDetails())
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('inventory_reservations', 0);
        $this->assertDatabaseHas('cart_items', ['quantity' => 1]);
    }

    public function test_delivery_agent_scope_exact_cod_collection_and_finance_reconciliation(): void
    {
        $variant = $this->makeSellableVariant();
        $this->addToCart($variant);
        $this->post(route('checkout.orders.store'), $this->checkoutDetails())->assertRedirect();
        $order = Order::query()->sole();
        $shipment = $order->shipment()->sole();
        $deliveryManager = $this->staffWithPermissions('fulfillment.shipments.assign');
        $agent = $this->staffWithPermissions(
            'fulfillment.shipments.view',
            'fulfillment.shipments.update',
            'fulfillment.cod.collect',
        );
        $otherAgent = $this->staffWithPermissions(
            'fulfillment.shipments.view',
            'fulfillment.shipments.update',
            'fulfillment.cod.collect',
        );

        $this->actingAs($deliveryManager)
            ->post(route('admin.fulfillment.assign', ['shipment' => $shipment->id]), [
                'delivery_agent_id' => $agent->id,
                'reason' => 'Assign route to active delivery agent.',
            ])
            ->assertRedirect(route('admin.fulfillment.index'));

        $this->actingAs($otherAgent)
            ->get(route('delivery.shipments.show', ['shipment' => $shipment->id]))
            ->assertNotFound();

        $this->actingAs($agent)
            ->post(route('delivery.shipments.update', ['shipment' => $shipment->id]), [
                'status' => 'out_for_delivery',
                'reason' => 'Shipment left the warehouse.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('inventory_stocks', [
            'product_variant_id' => $variant->id,
            'quantity' => 9,
            'reserved_quantity' => 0,
        ]);

        $this->actingAs($agent)
            ->post(route('delivery.shipments.update', ['shipment' => $shipment->id]), [
                'status' => 'delivered',
                'reason' => 'Customer paid a short amount.',
                'cod_amount' => '125.99',
            ])
            ->assertSessionHasErrors('cod_amount');

        $this->assertDatabaseCount('cod_collections', 0);
        $this->assertSame('out_for_delivery', $shipment->fresh()->status);

        $this->actingAs($agent)
            ->post(route('delivery.shipments.update', ['shipment' => $shipment->id]), [
                'status' => 'delivered',
                'reason' => 'Exact COD amount collected.',
                'cod_amount' => $order->grand_total,
            ])
            ->assertRedirect();

        $collection = $order->codCollection()->sole();
        $this->assertSame('cod_collected', $order->fresh()->payment_status);
        $this->assertSame($order->grand_total, $collection->collected_amount);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'fulfillment.cod.collected',
            'actor_id' => $agent->id,
        ]);

        $this->actingAs($agent)
            ->post(route('admin.cod-reconciliation.reconcile', ['collection' => $collection->id]), [
                'amount' => $collection->collected_amount,
                'reason' => 'Attempt reconciliation without finance permission.',
            ])
            ->assertForbidden();

        $accountant = $this->staffWithPermissions(
            'fulfillment.cod.view',
            'fulfillment.cod.reconcile',
        );

        $this->actingAs($accountant)
            ->post(route('admin.cod-reconciliation.reconcile', ['collection' => $collection->id]), [
                'amount' => '125.99',
                'reason' => 'Reconcile with an incorrect handover amount.',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('cod_reconciliations', 0);

        $this->actingAs($accountant)
            ->post(route('admin.cod-reconciliation.reconcile', ['collection' => $collection->id]), [
                'amount' => $collection->collected_amount,
                'reason' => 'Reconcile the verified cash handover.',
            ])
            ->assertRedirect(route('admin.cod-reconciliation.index'));

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'fulfillment.cod.reconciled',
            'actor_id' => $accountant->id,
        ]);
    }

    public function test_cancellation_releases_stock_and_expiry_closes_unassigned_cod_orders(): void
    {
        $variant = $this->makeSellableVariant();
        $this->addToCart($variant);
        $this->post(route('checkout.orders.store'), $this->checkoutDetails())->assertRedirect();
        $order = Order::query()->sole();
        $manager = $this->staffWithPermissions('orders.cancel');

        $this->actingAs($manager)
            ->post(route('admin.orders.cancel', ['orderNumber' => $order->order_number]), [
                'reason' => 'Customer requested cancellation before dispatch.',
            ])
            ->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('inventory_stocks', [
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 0,
        ]);
        $this->assertDatabaseHas('inventory_reservations', ['status' => 'released']);

        config(['orders.reservation_hours' => 1]);
        $this->actingAs($manager);
        $this->addToCart($variant);
        $this->post(route('checkout.orders.store'), $this->checkoutDetails())->assertRedirect();
        $expiringOrder = Order::query()->where('status', 'placed')->sole();

        $this->travel(61)->minutes();
        $this->artisan('orders:expire-pending-cod')->assertSuccessful();

        $this->assertSame('expired', $expiringOrder->fresh()->status);
        $this->assertDatabaseHas('inventory_reservations', ['status' => 'expired']);
        $this->assertDatabaseHas('inventory_stocks', [
            'product_variant_id' => $variant->id,
            'quantity' => 10,
            'reserved_quantity' => 0,
        ]);
    }

    private function addToCart(ProductVariant $variant): void
    {
        $this->post(route('cart.items.store'), [
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));
    }

    private function makeSellableVariant(): ProductVariant
    {
        $taxCategory = TaxCategory::query()->create([
            'code' => 'standard-vat',
            'name' => 'Standard VAT',
            'rate' => '15.00',
            'is_active' => true,
        ]);
        $product = Product::query()->create([
            'name' => 'Order test product',
            'slug' => 'order-test-product',
            'status' => 'active',
            'tax_category_id' => $taxCategory->id,
        ]);
        $variant = $product->variants()->create([
            'sku' => 'ORDER-001',
            'price' => '115.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);
        $warehouse = Warehouse::query()->where('code', Warehouse::MAIN_CODE)->sole();
        InventoryStock::query()->create([
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 10,
            'reserved_quantity' => 0,
        ]);

        return $variant;
    }

    private function configureShipping(): void
    {
        CheckoutShippingSetting::query()->create([
            'setting_key' => CheckoutShippingSetting::KEY,
            'country_code' => 'BD',
            'flat_rate' => '10.00',
            'delivery_estimate' => '2-5 business days',
            'tax_rate' => '10.00',
            'tax_inclusive' => false,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function checkoutDetails(): array
    {
        return [
            'name' => 'Test Customer',
            'email' => 'customer@example.test',
            'phone' => '+8801700000000',
            'address_line1' => '1 Example Road',
            'district' => 'Dhaka',
            'city' => 'Dhaka',
            'country_code' => 'BD',
        ];
    }

    private function staffWithPermissions(string ...$permissions): User
    {
        $user = User::factory()->create();
        $user->staffProfile()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }
}
