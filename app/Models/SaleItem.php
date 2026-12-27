<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id', 'product_id', 'quantity', 'unit_price', 
        'discount_amount', 'tax_amount', 'tax_rate', 'total_price', 'unit_id'
    ];

    protected function casts(): array
    {
        return [
            'quantity'    => 'float',
            'unit_price'  => 'decimal:2',
            'total_price' => 'decimal:2',
        ];
    }

    /** The sale this item belongs to */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** The product sold */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** The unit this item was sold in */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
}
