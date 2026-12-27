<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->unique()->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->decimal('credit_balance', 12, 2)->default(0); // Outstanding amount owed
            $table->decimal('loyalty_points', 12, 2)->default(0);
            $table->string('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('phone');
        });

        // Add customer_id to sales
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained('customers')->nullOnDelete();
            $table->decimal('cash_tendered', 12, 2)->nullable()->after('payment_method');
            $table->decimal('change_given', 12, 2)->nullable()->after('cash_tendered');
            $table->decimal('split_cash', 12, 2)->nullable()->after('change_given');
            $table->decimal('split_digital', 12, 2)->nullable()->after('split_cash');
            $table->boolean('is_refunded')->default(false)->after('notes');
            $table->foreignId('refunded_by')->nullable()->after('is_refunded')->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable()->after('refunded_by');
            $table->string('receipt_number')->nullable()->after('id');
        });

        // Add item-level discount to sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('discount_amount', 12, 2)->default(0)->after('unit_price');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('discount_amount');
            $table->decimal('tax_rate', 6, 2)->default(0)->after('tax_amount');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', fn($t) => $t->dropColumn(['discount_amount', 'tax_amount', 'tax_rate']));
        Schema::table('sales', fn($t) => $t->dropColumn([
            'customer_id', 'cash_tendered', 'change_given',
            'split_cash', 'split_digital', 'is_refunded',
            'refunded_by', 'refunded_at', 'receipt_number'
        ]));
        Schema::dropIfExists('customers');
    }
};
