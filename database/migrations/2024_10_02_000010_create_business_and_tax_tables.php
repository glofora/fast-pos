<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_settings', function (Blueprint $table) {
            $table->id();
            $table->string('shop_name')->default('My Shop');
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('gstin')->nullable();
            $table->string('currency_symbol')->default('₹');
            $table->string('currency_code')->default('INR');
            $table->string('logo_path')->nullable();
            $table->string('receipt_footer')->default('Thank you for shopping with us!');
            $table->boolean('show_gstin_on_receipt')->default(true);
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->string('name');           // e.g. "GST 5%", "GST 12%"
            $table->decimal('rate', 6, 2);    // e.g. 5.00
            $table->string('type')->default('percentage'); // percentage | fixed
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Add tax_rate_id to products
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('tax_rate_id')->nullable()->after('brand_id')->constrained('tax_rates')->nullOnDelete();
            $table->string('hsn_code')->nullable()->after('tax_rate_id');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn($t) => $t->dropColumn(['tax_rate_id', 'hsn_code']));
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('business_settings');
    }
};
