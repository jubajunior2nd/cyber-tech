<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('guest_lookup_token_hash', 64)->nullable()->unique();
            $table->timestamp('guest_lookup_token_used_at')->nullable();
            $table->string('status', 20)->default('placed');
            $table->string('payment_status', 20)->default('cod_pending');
            $table->string('fulfillment_status', 24)->default('unassigned');
            $table->string('recipient_name', 255);
            $table->string('recipient_email', 255);
            $table->string('recipient_phone', 16);
            $table->string('address_line1', 255);
            $table->string('address_line2', 255)->nullable();
            $table->string('district', 120);
            $table->string('city', 120);
            $table->string('postal_code', 24)->nullable();
            $table->char('country_code', 2);
            $table->char('currency', 3);
            $table->decimal('product_subtotal', 12, 2);
            $table->decimal('product_tax_total', 12, 2);
            $table->decimal('shipping_amount', 12, 2);
            $table->decimal('shipping_tax_amount', 12, 2);
            $table->decimal('shipping_tax_rate', 5, 2);
            $table->boolean('shipping_tax_inclusive');
            $table->decimal('grand_total', 12, 2);
            $table->timestamp('reservation_expires_at');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'reservation_expires_at']);
            $table->index(['payment_status', 'created_at']);
            $table->index(['fulfillment_status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('inventory_reservation_id')->nullable()->unique()
                ->constrained()->restrictOnDelete();
            $table->string('product_name', 255);
            $table->string('sku', 100);
            $table->json('variant_options')->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->string('tax_category_code', 64);
            $table->string('tax_category_name', 255);
            $table->decimal('tax_rate', 5, 2);
            $table->decimal('included_tax', 12, 2);
            $table->timestamps();

            $table->index(['order_id', 'id']);
        });

        Schema::create('order_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('state_type', 16);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('reason', 1000);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
            $table->index(['order_id', 'state_type', 'created_at']);
        });

        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('delivery_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('unassigned');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('out_for_delivery_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['delivery_agent_id', 'status']);
        });

        Schema::create('shipment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 32);
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();
            $table->foreignId('from_delivery_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_delivery_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 1000);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['shipment_id', 'created_at']);
        });

        Schema::create('cod_collections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('shipment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('expected_amount', 12, 2);
            $table->decimal('collected_amount', 12, 2);
            $table->timestamp('collected_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['collected_by', 'collected_at']);
        });

        Schema::create('cod_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cod_collection_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('expected_amount', 12, 2);
            $table->decimal('reconciled_amount', 12, 2);
            $table->string('reason', 1000);
            $table->timestamp('reconciled_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['reconciled_by', 'reconciled_at']);
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE orders ADD CONSTRAINT orders_owner_xor CHECK ((user_id IS NULL) <> (guest_lookup_token_hash IS NULL))',
            );
            DB::statement(
                'ALTER TABLE orders ADD CONSTRAINT orders_amounts_nonnegative CHECK (product_subtotal >= 0 AND product_tax_total >= 0 AND shipping_amount >= 0 AND shipping_tax_amount >= 0 AND grand_total >= 0)',
            );
            DB::statement(
                'ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_range CHECK (quantity BETWEEN 1 AND 99)',
            );
            DB::statement(
                'ALTER TABLE order_items ADD CONSTRAINT order_items_amounts_nonnegative CHECK (unit_price >= 0 AND line_total >= 0 AND tax_rate BETWEEN 0 AND 100 AND included_tax >= 0)',
            );
            DB::statement(
                'ALTER TABLE cod_collections ADD CONSTRAINT cod_collections_exact_amount CHECK (expected_amount = collected_amount)',
            );
            DB::statement(
                'ALTER TABLE cod_reconciliations ADD CONSTRAINT cod_reconciliations_exact_amount CHECK (expected_amount = reconciled_amount)',
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER orders_validate_insert
                BEFORE INSERT ON orders
                FOR EACH ROW
                WHEN (NEW.user_id IS NULL AND NEW.guest_lookup_token_hash IS NULL)
                    OR (NEW.user_id IS NOT NULL AND NEW.guest_lookup_token_hash IS NOT NULL)
                    OR NEW.product_subtotal < 0 OR NEW.product_tax_total < 0
                    OR NEW.shipping_amount < 0 OR NEW.shipping_tax_amount < 0
                    OR NEW.grand_total < 0
                BEGIN
                    SELECT RAISE(ABORT, 'invalid order owner or amount');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER orders_validate_update
                BEFORE UPDATE ON orders
                FOR EACH ROW
                WHEN (NEW.user_id IS NULL AND NEW.guest_lookup_token_hash IS NULL)
                    OR (NEW.user_id IS NOT NULL AND NEW.guest_lookup_token_hash IS NOT NULL)
                    OR NEW.product_subtotal < 0 OR NEW.product_tax_total < 0
                    OR NEW.shipping_amount < 0 OR NEW.shipping_tax_amount < 0
                    OR NEW.grand_total < 0
                BEGIN
                    SELECT RAISE(ABORT, 'invalid order owner or amount');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER order_items_validate_insert
                BEFORE INSERT ON order_items
                FOR EACH ROW
                WHEN NEW.quantity < 1 OR NEW.quantity > 99
                    OR NEW.unit_price < 0 OR NEW.line_total < 0
                    OR NEW.tax_rate < 0 OR NEW.tax_rate > 100 OR NEW.included_tax < 0
                BEGIN
                    SELECT RAISE(ABORT, 'invalid order item quantity or amount');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER cod_collections_validate_insert
                BEFORE INSERT ON cod_collections
                FOR EACH ROW
                WHEN NEW.expected_amount < 0 OR NEW.expected_amount != NEW.collected_amount
                BEGIN
                    SELECT RAISE(ABORT, 'COD collection must equal the expected order amount');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER cod_reconciliations_validate_insert
                BEFORE INSERT ON cod_reconciliations
                FOR EACH ROW
                WHEN NEW.expected_amount < 0 OR NEW.expected_amount != NEW.reconciled_amount
                BEGIN
                    SELECT RAISE(ABORT, 'COD reconciliation must equal the expected collection amount');
                END
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cod_reconciliations');
        Schema::dropIfExists('cod_collections');
        Schema::dropIfExists('shipment_events');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
