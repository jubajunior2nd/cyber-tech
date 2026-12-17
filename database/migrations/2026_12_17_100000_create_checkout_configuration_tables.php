<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 64)->unique();
            $table->string('name', 255)->unique();
            $table->decimal('rate', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->foreignId('tax_category_id')->nullable()->after('brand_id')
                ->constrained('tax_categories')->restrictOnDelete();
        });

        Schema::create('checkout_shipping_settings', function (Blueprint $table): void {
            $table->string('setting_key', 32)->primary();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->char('country_code', 2)->default('BD');
            $table->decimal('flat_rate', 12, 2)->nullable();
            $table->string('delivery_estimate', 255)->nullable();
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->boolean('tax_inclusive')->nullable();
            $table->timestamps();
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement(
                'ALTER TABLE tax_categories ADD CONSTRAINT tax_categories_rate_range CHECK (rate >= 0 AND rate <= 100)',
            );
            DB::statement(
                'ALTER TABLE checkout_shipping_settings ADD CONSTRAINT checkout_shipping_rate_nonnegative CHECK (flat_rate IS NULL OR flat_rate >= 0)',
            );
            DB::statement(
                'ALTER TABLE checkout_shipping_settings ADD CONSTRAINT checkout_shipping_tax_range CHECK (tax_rate IS NULL OR (tax_rate >= 0 AND tax_rate <= 100))',
            );
        } elseif ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER tax_categories_validate_insert
                BEFORE INSERT ON tax_categories
                FOR EACH ROW
                WHEN NEW.rate < 0 OR NEW.rate > 100
                BEGIN
                    SELECT RAISE(ABORT, 'tax category rate must be between 0 and 100');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER tax_categories_validate_update
                BEFORE UPDATE ON tax_categories
                FOR EACH ROW
                WHEN NEW.rate < 0 OR NEW.rate > 100
                BEGIN
                    SELECT RAISE(ABORT, 'tax category rate must be between 0 and 100');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER checkout_shipping_settings_validate_insert
                BEFORE INSERT ON checkout_shipping_settings
                FOR EACH ROW
                WHEN (NEW.flat_rate IS NOT NULL AND NEW.flat_rate < 0)
                    OR (NEW.tax_rate IS NOT NULL AND (NEW.tax_rate < 0 OR NEW.tax_rate > 100))
                BEGIN
                    SELECT RAISE(ABORT, 'invalid checkout shipping configuration');
                END
                SQL);
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER checkout_shipping_settings_validate_update
                BEFORE UPDATE ON checkout_shipping_settings
                FOR EACH ROW
                WHEN (NEW.flat_rate IS NOT NULL AND NEW.flat_rate < 0)
                    OR (NEW.tax_rate IS NOT NULL AND (NEW.tax_rate < 0 OR NEW.tax_rate > 100))
                BEGIN
                    SELECT RAISE(ABORT, 'invalid checkout shipping configuration');
                END
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_shipping_settings');
        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tax_category_id');
        });
        Schema::dropIfExists('tax_categories');
    }
};
