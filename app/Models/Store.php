<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    use HasFactory;

    public const TRAINING_EMAIL = 'training-store@fastpos.invalid';

    protected $fillable = ['name', 'owner_name', 'phone', 'whatsapp_number', 'email', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function businessSetting()
    {
        return $this->hasOne(BusinessSetting::class);
    }
}
