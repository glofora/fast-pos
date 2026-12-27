<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\BelongsToStore;

class Shift extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = [
        'user_id', 'opened_at', 'closed_at', 'opening_balance',
        'cash_sales', 'digital_sales', 'expected_closing_balance',
        'actual_closing_balance', 'cash_discrepancy', 'status', 'notes', 'store_id',
    ];

    protected function casts(): array
    {
        return [
            'opened_at'                => 'datetime',
            'closed_at'                => 'datetime',
            'opening_balance'          => 'decimal:2',
            'cash_sales'               => 'decimal:2',
            'digital_sales'            => 'decimal:2',
            'expected_closing_balance' => 'decimal:2',
            'actual_closing_balance'   => 'decimal:2',
            'cash_discrepancy'         => 'decimal:2',
        ];
    }

    /** The cashier who opened this shift */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Sales that occurred during this shift */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Compute expected closing balance:
     * opening_balance + cash_sales (digital sales are not in the drawer)
     */
    public function computeExpectedClosing(): float
    {
        return (float) $this->opening_balance + (float) $this->cash_sales;
    }

    /** Compute and store discrepancy on shift close */
    public function closeShift(float $actualBalance, ?string $notes = null): void
    {
        $expected = $this->computeExpectedClosing();
        $this->update([
            'closed_at'                => now(),
            'expected_closing_balance' => $expected,
            'actual_closing_balance'   => $actualBalance,
            'cash_discrepancy'         => $actualBalance - $expected,
            'status'                   => 'closed',
            'notes'                    => $notes,
        ]);
    }
}
