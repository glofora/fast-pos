<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\BelongsToStore;

class Sale extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = [
        'receipt_number', 'shift_id', 'user_id', 'customer_id',
        'total_amount', 'tax_amount', 'discount_amount',
        'payment_method', 'cash_tendered', 'change_given',
        'split_cash', 'split_digital',
        'loyalty_points_earned', 'loyalty_points_redeemed', 'loyalty_points_redeemed_amount',
        'paid_at', 'notes',
        'is_refunded', 'refunded_by', 'refunded_at', 'store_id',
    ];

    protected function casts(): array
    {
        return [
            'paid_at'         => 'datetime',
            'refunded_at'     => 'datetime',
            'total_amount'    => 'decimal:2',
            'tax_amount'      => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'cash_tendered'   => 'decimal:2',
            'change_given'    => 'decimal:2',
            'split_cash'      => 'decimal:2',
            'split_digital'   => 'decimal:2',
            'loyalty_points_earned' => 'decimal:2',
            'loyalty_points_redeemed' => 'decimal:2',
            'loyalty_points_redeemed_amount' => 'decimal:2',
            'is_refunded'     => 'boolean',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (self $sale) {
            $sale->receipt_number ??= 'RCP-' . strtoupper(uniqid());
        });
    }

    public function shift(): BelongsTo      { return $this->belongsTo(Shift::class); }
    public function user(): BelongsTo       { return $this->belongsTo(User::class); }
    public function customer(): BelongsTo   { return $this->belongsTo(Customer::class); }
    public function refundedBy(): BelongsTo { return $this->belongsTo(User::class, 'refunded_by'); }
    public function items(): HasMany        { return $this->hasMany(SaleItem::class); }

    /** Process a full refund */
    public function refund(): void
    {
        if ($this->is_refunded) return;

        // Restore stock for each item using StockManager
        $stockManager = app(\App\Services\StockManager::class);
        foreach ($this->items as $item) {
            $stockManager->addStock(
                productId: $item->product_id,
                quantity: $item->quantity,
                unitId: $item->unit_id,
                note: "Refund for {$this->receipt_number}",
                sourceType: 'return',
                sourceId: $this->id
            );
        }

        // Reverse shift totals
        $shift = $this->shift;
        if ($shift && $shift->status === 'open') {
            $cashPart = $this->split_cash ?? ($this->payment_method === 'cash' ? $this->total_amount : 0);
            $digitalPart = $this->split_digital ?? ($this->payment_method !== 'cash' ? $this->total_amount : 0);
            $shift->decrement('cash_sales', $cashPart);
            $shift->decrement('digital_sales', $digitalPart);
        }

        // Adjust loyalty points on refund
        if ($this->customer_id && $customer = $this->customer) {
            if ($this->loyalty_points_earned > 0) {
                $customer->decrement('loyalty_points', $this->loyalty_points_earned);
            }
            if ($this->loyalty_points_redeemed > 0) {
                $customer->increment('loyalty_points', $this->loyalty_points_redeemed);
            }
        }

        $this->update([
            'is_refunded' => true,
            'refunded_by' => auth()->id(),
            'refunded_at' => now(),
        ]);
    }
}
