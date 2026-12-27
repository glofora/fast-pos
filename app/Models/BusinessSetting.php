<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\BelongsToStore;

class BusinessSetting extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = [
        'shop_name', 'address', 'city', 'state', 'phone', 'email',
        'gstin', 'currency_symbol', 'currency_code', 'logo_path',
        'receipt_footer', 'show_gstin_on_receipt', 'store_id',
        'enable_loyalty', 'loyalty_earn_rate', 'loyalty_redeem_rate', 'loyalty_min_redemption_points',
    ];

    protected function casts(): array
    {
        return [
            'show_gstin_on_receipt' => 'boolean',
            'enable_loyalty' => 'boolean',
            'loyalty_earn_rate' => 'decimal:2',
            'loyalty_redeem_rate' => 'decimal:2',
            'loyalty_min_redemption_points' => 'decimal:2',
        ];
    }

    /** Get (or create default) settings singleton */
    public static function instance(): self
    {
        $storeId = auth()->check() ? auth()->user()->store_id : null;
        if ($storeId) {
            return static::firstOrCreate(['store_id' => $storeId], [
                'shop_name'       => 'My Shop',
                'currency_symbol' => '₹',
                'currency_code'   => 'INR',
                'receipt_footer'  => 'Thank you for shopping with us!',
            ]);
        }

        return static::firstOrCreate(['id' => 1], [
            'shop_name'       => 'My Shop',
            'currency_symbol' => '₹',
            'currency_code'   => 'INR',
            'receipt_footer'  => 'Thank you for shopping with us!',
        ]);
    }
}
