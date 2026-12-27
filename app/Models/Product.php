<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\BelongsToStore;

class Product extends Model
{
    use HasFactory, BelongsToStore;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($product) {
            if (empty($product->base_unit_id)) {
                $unitShort = $product->unit ?: 'pcs';
                $unit = Unit::where('short_name', $unitShort)->first();
                if (!$unit) {
                    $unit = Unit::firstOrCreate(
                        ['short_name' => $unitShort],
                        ['name' => ucfirst($unitShort)]
                    );
                }
                $product->base_unit_id = $unit->id;
            }
        });
    }

    protected $fillable = [
        'name', 'sku', 'barcode', 'category_id', 'brand_id',
        'tax_rate_id', 'hsn_code',
        'cost_price', 'selling_price', 'stock_balance',
        'unit', 'image', 'is_active', 'store_id', 'base_unit_id',
        'reorder_level',
    ];

    protected function casts(): array
    {
        return [
            'is_active'     => 'boolean',
            'cost_price'    => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock_balance' => 'float',
            'reorder_level' => 'integer',
        ];
    }

    /** The base unit of this product (absolute smallest unit) */
    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    /** Custom unit conversions defined for this product */
    public function unitConversions(): HasMany
    {
        return $this->hasMany(UnitConversion::class);
    }

    /** The category this product belongs to */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** The brand this product belongs to (nullable) */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** The tax rate assigned to this product */
    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    /** Inventory ledger history for this product */
    public function inventoryLedgers(): HasMany
    {
        return $this->hasMany(InventoryLedger::class);
    }

    /** Stock batches for FEFO tracking */
    public function batches(): HasMany
    {
        return $this->hasMany(StockBatch::class);
    }

    /** Sale items containing this product */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /** Scope: active products only */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
