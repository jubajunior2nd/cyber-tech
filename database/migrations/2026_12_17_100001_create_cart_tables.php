<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('guest_token_hash', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();

            $table->unique(['cart_id', 'product_variant_id']);
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE carts ADD CONSTRAINT carts_single_owner CHECK ((user_id IS NULL) <> (guest_token_hash IS NULL))',
            );
            DB::statement(
                'ALTER TABLE cart_items ADD CONSTRAINT cart_items_quantity_range CHECK (quantity BETWEEN 1 AND 99)',
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER carts_validate_owner_insert
                BEFORE INSERT ON carts
                FOR EACH ROW
                WHEN (NEW.user_id IS NULL AND NEW.guest_token_hash IS NULL)
                    OR (NEW.user_id IS NOT NULL AND NEW.guest_token_hash IS NOT NULL)
                BEGIN
                    SELECT RAISE(ABORT, 'cart must have exactly one owner');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER carts_validate_owner_update
                BEFORE UPDATE ON carts
                FOR EACH ROW
                WHEN (NEW.user_id IS NULL AND NEW.guest_token_hash IS NULL)
                    OR (NEW.user_id IS NOT NULL AND NEW.guest_token_hash IS NOT NULL)
                BEGIN
                    SELECT RAISE(ABORT, 'cart must have exactly one owner');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER cart_items_validate_quantity_insert
                BEFORE INSERT ON cart_items
                FOR EACH ROW
                WHEN NEW.quantity < 1 OR NEW.quantity > 99
                BEGIN
                    SELECT RAISE(ABORT, 'cart item quantity is outside the allowed range');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER cart_items_validate_quantity_update
                BEFORE UPDATE ON cart_items
                FOR EACH ROW
                WHEN NEW.quantity < 1 OR NEW.quantity > 99
                BEGIN
                    SELECT RAISE(ABORT, 'cart item quantity is outside the allowed range');
                END
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};
