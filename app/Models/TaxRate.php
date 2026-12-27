<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\BelongsToStore;

class TaxRate extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = ['name', 'rate', 'type', 'is_default', 'is_active', 'store_id'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean', 'rate' => 'decimal:2'];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Get the default tax rate */
    public static function getDefault(): ?self
    {
        return static::where('is_default', true)->where('is_active', true)->first();
    }
}
