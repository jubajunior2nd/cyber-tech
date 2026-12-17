<?php

namespace Tests\Feature\Inventory;

use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\AdjustInventoryStock;
use App\Services\Inventory\ReserveInventory;
use App\Services\Inventory\UpdateInventoryReservation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_inventory_manager_can_view_adjust_and_audit_stock(): void
    {
        $manager = $this->makeInventoryManager();
        $variant = $this->makeVariant($manager);

        $this->actingAs($manager)
            ->get(route('inventory.stock.index'))
            ->assertOk()
            ->assertSee($variant->sku)
            ->assertSee('Adjust stock');

        $this->post(route('inventory.stock.adjust', $variant), [
            'quantity_delta' => '25',
            'reason' => 'Opening stock count.',
        ])->assertRedirect(route('inventory.stock.index'));

        $stock = InventoryStock::query()->sole();
        $this->assertSame(25, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_stock_id' => $stock->id,
            'actor_id' => $manager->id,
            'type' => 'adjustment',
            'quantity_delta' => 25,
            'reason' => 'Opening stock count.',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'inventory.stock.adjusted',
            'reason' => 'Opening stock count.',
        ]);

        $this->get(route('inventory.movements.index'))
            ->assertOk()
            ->assertSee($variant->sku)
            ->assertSee('Opening stock count.');
    }

    public function test_stock_adjustment_cannot_reduce_on_hand_below_active_reservations(): void
    {
        $manager = $this->makeInventoryManager();
        $variant = $this->makeVariant($manager);
        $this->actingAs($manager);

        $this->post(route('inventory.stock.adjust', $variant), [
            'quantity_delta' => 10,
            'reason' => 'Initial count.',
        ])->assertRedirect();

        $reservation = app(ReserveInventory::class)->handle(
            $variant,
            7,
            now()->addHour(),
            'Hold stock for pending checkout.',
        );

        $this->post(route('inventory.stock.adjust', $variant), [
            'quantity_delta' => -4,
            'reason' => 'Attempt to remove reserved stock.',
        ])->assertSessionHasErrors('quantity_delta');

        $this->assertSame(10, $reservation->stock->fresh()->quantity);
        $this->assertSame(7, $reservation->stock->fresh()->reserved_quantity);
        $this->assertDatabaseCount('inventory_movements', 2);
    }

    public function test_reservations_prevent_overselling_and_can_be_released_only_once(): void
    {
        $manager = $this->makeInventoryManager();
        $variant = $this->makeVariant($manager);
        app(AdjustInventoryStock::class)->handle(
            $manager,
            $variant,
            5,
            'Opening stock.',
        );

        $reservation = app(ReserveInventory::class)->handle(
            $variant,
            4,
            now()->addHour(),
            'Reserve for checkout.',
            $manager,
        );

        try {
            app(ReserveInventory::class)->handle(
                $variant,
                2,
                now()->addHour(),
                'Attempt to reserve unavailable stock.',
                $manager,
            );
            $this->fail('A reservation must not exceed available stock.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('quantity', $exception->errors());
        }

        $stock = $reservation->stock()->firstOrFail();
        $this->assertSame(5, $stock->quantity);
        $this->assertSame(4, $stock->reserved_quantity);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'inventory.reservation.created',
            'reason' => 'Reserve for checkout.',
        ]);

        $updates = app(UpdateInventoryReservation::class);
        $this->assertTrue($updates->release((int) $reservation->id, $manager, 'Checkout was abandoned.'));
        $this->assertFalse($updates->release((int) $reservation->id, $manager, 'Duplicate release.'));

        $stock->refresh();
        $this->assertSame(5, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
        $this->assertSame('released', $reservation->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'inventory.reservation.released',
            'reason' => 'Checkout was abandoned.',
        ]);
    }

    public function test_consuming_a_reservation_reduces_both_physical_and_reserved_stock(): void
    {
        $manager = $this->makeInventoryManager();
        $variant = $this->makeVariant($manager);
        app(AdjustInventoryStock::class)->handle(
            $manager,
            $variant,
            8,
            'Opening stock.',
        );

        $reservation = app(ReserveInventory::class)->handle(
            $variant,
            3,
            now()->addHour(),
            'Reserve for completed order.',
            $manager,
        );

        $this->assertTrue(app(UpdateInventoryReservation::class)->consume(
            (int) $reservation->id,
            $manager,
            'Order fulfilled.',
        ));

        $stock = $reservation->stock()->firstOrFail();
        $this->assertSame(5, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'inventory_reservation_id' => $reservation->id,
            'type' => 'consumed',
            'quantity_delta' => -3,
            'reserved_delta' => -3,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'inventory.reservation.consumed',
            'reason' => 'Order fulfilled.',
        ]);
    }

    public function test_scheduler_releases_expired_reservations_and_records_an_immutable_movement(): void
    {
        $manager = $this->makeInventoryManager();
        $variant = $this->makeVariant($manager);
        app(AdjustInventoryStock::class)->handle(
            $manager,
            $variant,
            4,
            'Opening stock.',
        );
        $reservation = app(ReserveInventory::class)->handle(
            $variant,
            2,
            now()->addMinute(),
            'Temporary checkout reservation.',
            $manager,
        );

        $this->travel(2)->minutes();
        $this->artisan('inventory:expire-reservations')->assertSuccessful();
        $this->artisan('inventory:expire-reservations')->assertSuccessful();

        $stock = $reservation->stock()->firstOrFail();
        $this->assertSame(4, $stock->quantity);
        $this->assertSame(0, $stock->reserved_quantity);
        $this->assertSame('expired', $reservation->fresh()->status);

        $movement = InventoryMovement::query()->where('type', 'expired')->sole();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'inventory.reservation.expired',
            'reason' => 'Reservation expired.',
        ]);
        $this->expectException(LogicException::class);
        $movement->update(['reason' => 'Tamper with movement history.']);
    }

    public function test_inventory_routes_require_separate_view_and_adjust_permissions(): void
    {
        $variant = $this->makeVariant(User::factory()->create());

        $customer = User::factory()->create();
        $this->actingAs($customer)
            ->get(route('inventory.stock.index'))
            ->assertForbidden();

        $viewer = User::factory()->create();
        $viewer->staffProfile()->create();
        $viewer->givePermissionTo('inventory.stock.view');

        $this->actingAs($viewer)
            ->get(route('inventory.stock.index'))
            ->assertOk();
        $this->post(route('inventory.stock.adjust', $variant), [
            'quantity_delta' => 1,
            'reason' => 'View-only user attempt.',
        ])->assertForbidden();

        $adjuster = User::factory()->create();
        $adjuster->staffProfile()->create();
        $adjuster->givePermissionTo('inventory.stock.adjust');

        $this->actingAs($adjuster)
            ->post(route('inventory.stock.adjust', $variant), [
                'quantity_delta' => 1,
                'reason' => 'Adjust without view permission.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('inventory_stocks', 0);
    }

    public function test_inventory_adjustment_validation_rejects_zero_and_missing_reason(): void
    {
        $manager = $this->makeInventoryManager();
        $variant = $this->makeVariant($manager);

        $this->actingAs($manager)
            ->post(route('inventory.stock.adjust', $variant), [
                'quantity_delta' => 0,
                'reason' => '',
            ])
            ->assertSessionHasErrors(['quantity_delta', 'reason']);

        $this->assertDatabaseCount('inventory_stocks', 0);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_database_rejects_reserved_stock_above_physical_quantity(): void
    {
        $variant = $this->makeVariant(User::factory()->create());
        $warehouse = Warehouse::query()->where('code', Warehouse::MAIN_CODE)->sole();

        $this->expectException(QueryException::class);
        DB::table('inventory_stocks')->insert([
            'product_variant_id' => $variant->id,
            'warehouse_id' => $warehouse->id,
            'quantity' => 3,
            'reserved_quantity' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeInventoryManager(): User
    {
        $manager = User::factory()->create();
        $manager->staffProfile()->create();
        $manager->assignRole('inventory-manager');

        return $manager;
    }

    private function makeVariant(User $actor): ProductVariant
    {
        $product = Product::query()->create([
            'name' => 'Inventory test product',
            'slug' => 'inventory-test-'.$actor->id,
            'status' => 'draft',
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        return $product->variants()->create([
            'sku' => 'INV-'.$actor->id,
            'price' => '10.00',
            'currency' => 'BDT',
            'is_active' => true,
        ]);
    }
}
