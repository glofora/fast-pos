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
            $table->decimal('stock_balance', 16, 4)->default(0.0000)->change();
        });

        Schema::table('stock_batches', function (Blueprint $table) {
            $table->decimal('quantity', 16, 4)->default(0.0000)->change();
            $table->decimal('initial_quantity', 16, 4)->default(0.0000)->change();
        });

        Schema::table('inventory_ledgers', function (Blueprint $table) {
            $table->decimal('quantity_delta', 16, 4)->default(0.0000)->change();
            $table->decimal('balance_after', 16, 4)->default(0.0000)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('stock_balance')->default(0)->change();
        });

        Schema::table('stock_batches', function (Blueprint $table) {
            $table->integer('quantity')->default(0)->change();
            $table->integer('initial_quantity')->default(0)->change();
        });

        Schema::table('inventory_ledgers', function (Blueprint $table) {
            $table->integer('quantity_delta')->default(0)->change();
            $table->integer('balance_after')->default(0)->change();
        });
    }
};
