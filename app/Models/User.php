<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\BelongsToStore;

class User extends Authenticatable
{
    use HasFactory, Notifiable, BelongsToStore;

    protected $fillable = ['name', 'email', 'password', 'role', 'store_id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    /** Check if user is an admin */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Check if user is a cashier */
    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    /** Shifts opened by this user */
    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    /** Active open shift for this user */
    public function activeShift()
    {
        return $this->shifts()->where('status', 'open')->latest()->first();
    }

    /** Sales made during this user's session */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }
}
