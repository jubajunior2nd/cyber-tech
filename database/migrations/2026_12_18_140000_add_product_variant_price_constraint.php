<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE product_variants ADD CONSTRAINT product_variants_price_nonnegative CHECK (price >= 0)',
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER product_variants_validate_insert
                BEFORE INSERT ON product_variants
                FOR EACH ROW
                WHEN NEW.price < 0
                BEGIN
                    SELECT RAISE(ABORT, 'product variant price must be non-negative');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER product_variants_validate_update
                BEFORE UPDATE ON product_variants
                FOR EACH ROW
                WHEN NEW.price < 0
                BEGIN
                    SELECT RAISE(ABORT, 'product variant price must be non-negative');
                END
                SQL);
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE product_variants DROP CONSTRAINT product_variants_price_nonnegative',
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS product_variants_validate_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS product_variants_validate_update');
        }
    }
};
