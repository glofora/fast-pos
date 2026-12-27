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
        // 1. Add reorder_level to products
        Schema::table('products', function (Blueprint $table) {
            $table->integer('reorder_level')->default(0);
        });

        // 2. Create stock_batches table
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->onDelete('cascade');
            $table->string('batch_number');
            $table->date('expiry_date')->nullable()->index();
            $table->integer('quantity')->default(0); // remaining quantity in base units
            $table->integer('initial_quantity')->default(0); // initial quantity in base units
            $table->decimal('cost_price', 12, 4)->default(0);
            $table->foreignId('store_id')->nullable()->constrained()->onDelete('cascade');
            $table->timestamps();
        });

        // 3. Rename and modify stock_movements to inventory_ledgers
        Schema::rename('stock_movements', 'inventory_ledgers');

        Schema::table('inventory_ledgers', function (Blueprint $table) {
            $table->renameColumn('type', 'source_type');
            $table->renameColumn('quantity', 'quantity_delta');
        });

        Schema::table('inventory_ledgers', function (Blueprint $table) {
            $table->unsignedBigInteger('batch_id')->nullable()->index();
            $table->unsignedBigInteger('source_id')->nullable()->index();
            $table->integer('balance_after')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_ledgers', function (Blueprint $table) {
            $table->dropColumn(['batch_id', 'source_id', 'balance_after']);
            $table->renameColumn('source_type', 'type');
            $table->renameColumn('quantity_delta', 'quantity');
        });

        Schema::rename('inventory_ledgers', 'stock_movements');

        Schema::dropIfExists('stock_batches');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('reorder_level');
        });
    }
};
