<?php

namespace App\Traits;

use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToStore
{
    public static function bootBelongsToStore()
    {
        static::creating(function (Model $model) {
            // Use hasUser() to avoid infinite loops when the guard is resolving the User model itself
            if (auth()->hasUser() && auth()->user()->store_id && !array_key_exists('store_id', $model->getAttributes())) {
                $model->store_id = auth()->user()->store_id;
            }
        });

        static::addGlobalScope('store', function (Builder $builder) {
            // Use hasUser() to avoid infinite loops when the guard is resolving the User model itself
            if (auth()->hasUser() && auth()->user()->store_id) {
                $builder->where($builder->getQuery()->from . '.store_id', auth()->user()->store_id);
            }
        });
    }

    public function store()
    {
        return $this->belongsTo(Store::class);
    }
}
