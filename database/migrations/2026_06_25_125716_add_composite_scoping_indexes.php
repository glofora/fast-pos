<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['store_id', 'is_active', 'category_id'], 'products_store_active_cat_idx');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->index(['store_id', 'created_at'], 'sales_store_created_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->index(['store_id', 'phone'], 'customers_store_phone_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->index(['store_id', 'slug'], 'categories_store_slug_idx');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->index(['store_id', 'slug'], 'brands_store_slug_idx');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['store_id', 'product_id'], 'stock_movements_store_product_idx');
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->index(['store_id', 'status'], 'shifts_store_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_store_active_cat_idx');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex('sales_store_created_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_store_phone_idx');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('categories_store_slug_idx');
        });

        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex('brands_store_slug_idx');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_store_product_idx');
        });

        Schema::table('shifts', function (Blueprint $table) {
            $table->dropIndex('shifts_store_status_idx');
        });
    }
};
