<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

use App\Traits\BelongsToStore;

class PrinterSetting extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = ['user_id', 'type', 'preview_mode', 'layout_css', 'store_id'];

    protected function casts(): array
    {
        return ['preview_mode' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Get the print CSS width class for this printer type */
    public function printWidth(): string
    {
        return match ($this->type) {
            'thermal_80mm' => '80mm',
            'thermal_58mm' => '58mm',
            default        => '210mm', // A4
        };
    }
}
