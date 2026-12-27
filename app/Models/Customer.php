<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\BelongsToStore;

class Customer extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = [
        'name', 'phone', 'email', 'address',
        'credit_balance', 'loyalty_points', 'notes', 'is_active', 'store_id',
    ];

    protected function casts(): array
    {
        return [
            'credit_balance' => 'decimal:2',
            'loyalty_points' => 'decimal:2',
            'is_active'      => 'boolean',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** Add to credit balance (customer owes more) */
    public function addCredit(float $amount): void
    {
        $this->increment('credit_balance', $amount);
    }

    /** Reduce credit balance (customer pays) */
    public function settleCredit(float $amount): void
    {
        $this->decrement('credit_balance', $amount);
    }
}
