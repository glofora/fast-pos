<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\BelongsToStore;

class Category extends Model
{
    use HasFactory, BelongsToStore;

    protected $fillable = ['name', 'slug', 'store_id'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
