<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            $table->boolean('enable_loyalty')->default(false)->after('show_gstin_on_receipt');
            $table->decimal('loyalty_earn_rate', 12, 2)->default(1.00)->after('enable_loyalty'); // Points earned per ₹100
            $table->decimal('loyalty_redeem_rate', 12, 2)->default(1.00)->after('loyalty_earn_rate'); // Value in ₹ per 1 point
            $table->decimal('loyalty_min_redemption_points', 12, 2)->default(0.00)->after('loyalty_redeem_rate'); // Min points to redeem
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('loyalty_points_earned', 12, 2)->default(0.00)->after('split_digital');
            $table->decimal('loyalty_points_redeemed', 12, 2)->default(0.00)->after('loyalty_points_earned');
            $table->decimal('loyalty_points_redeemed_amount', 12, 2)->default(0.00)->after('loyalty_points_redeemed');
        });
    }

    public function down(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            $table->dropColumn([
                'enable_loyalty',
                'loyalty_earn_rate',
                'loyalty_redeem_rate',
                'loyalty_min_redemption_points'
            ]);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'loyalty_points_earned',
                'loyalty_points_redeemed',
                'loyalty_points_redeemed_amount'
            ]);
        });
    }
};
