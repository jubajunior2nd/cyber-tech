<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->index(['is_active', 'currency', 'product_id', 'price'], 'product_variants_public_catalog_index');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->index(['is_active', 'name'], 'categories_public_navigation_index');
        });

        Schema::table('brands', function (Blueprint $table): void {
            $table->index(['is_active', 'name'], 'brands_public_navigation_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['is_active', 'id'], 'users_active_recent_index');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropIndex('product_variants_public_catalog_index');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropIndex('categories_public_navigation_index');
        });

        Schema::table('brands', function (Blueprint $table): void {
            $table->dropIndex('brands_public_navigation_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_active_recent_index');
        });
    }
};
