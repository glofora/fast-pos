<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\BelongsToStore;

class StockBatch extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = [
        'product_id',
        'batch_number',
        'expiry_date',
        'quantity',
        'initial_quantity',
        'cost_price',
        'store_id'
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'initial_quantity' => 'float',
            'cost_price' => 'decimal:4',
            'expiry_date' => 'date',
        ];
    }

    /** The product this batch belongs to */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
