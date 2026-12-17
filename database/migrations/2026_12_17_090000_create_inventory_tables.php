<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_stocks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->timestamps();

            $table->unique(['product_variant_id', 'warehouse_id']);
        });

        Schema::create('inventory_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_stock_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->enum('status', ['active', 'released', 'consumed', 'expired'])->default('active');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_stock_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_reservation_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['adjustment', 'reserved', 'released', 'consumed', 'expired']);
            $table->bigInteger('quantity_delta')->default(0);
            $table->bigInteger('reserved_delta')->default(0);
            $table->string('reason', 1000);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['inventory_stock_id', 'created_at']);
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE inventory_stocks ADD CONSTRAINT inventory_stocks_reserved_lte_quantity CHECK (reserved_quantity <= quantity)',
            );
            DB::statement(
                'ALTER TABLE inventory_reservations ADD CONSTRAINT inventory_reservations_quantity_positive CHECK (quantity > 0)',
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER inventory_stocks_validate_insert
                BEFORE INSERT ON inventory_stocks
                FOR EACH ROW
                WHEN NEW.quantity < 0 OR NEW.quantity > 4294967295
                    OR NEW.reserved_quantity < 0 OR NEW.reserved_quantity > NEW.quantity
                BEGIN
                    SELECT RAISE(ABORT, 'inventory stock quantity invariant violated');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER inventory_stocks_validate_update
                BEFORE UPDATE ON inventory_stocks
                FOR EACH ROW
                WHEN NEW.quantity < 0 OR NEW.quantity > 4294967295
                    OR NEW.reserved_quantity < 0 OR NEW.reserved_quantity > NEW.quantity
                BEGIN
                    SELECT RAISE(ABORT, 'inventory stock quantity invariant violated');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER inventory_reservations_validate_insert
                BEFORE INSERT ON inventory_reservations
                FOR EACH ROW
                WHEN NEW.quantity <= 0 OR NEW.quantity > 4294967295
                BEGIN
                    SELECT RAISE(ABORT, 'inventory reservation quantity must be positive');
                END
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('warehouses');
    }
};
