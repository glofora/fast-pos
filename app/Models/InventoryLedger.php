<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\BelongsToStore;

class InventoryLedger extends Model
{
    use HasFactory, BelongsToStore;

    protected $table = 'inventory_ledgers';

    protected $fillable = [
        'product_id',
        'batch_id',
        'user_id',
        'store_id',
        'source_type',
        'source_id',
        'quantity_delta',
        'balance_after',
        'note'
    ];

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'float',
            'balance_after' => 'float',
        ];
    }

    /** The product this ledger record belongs to */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** The specific batch this ledger record belongs to (if any) */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    /** The user who performed this operation */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
