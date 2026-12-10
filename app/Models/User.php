<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function kitchenOrders(): HasMany
    {
        return $this->hasMany(KitchenOrder::class, 'waiter_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(Notification::class)->unread();
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function isAdmin(): bool
    {
        return $this->role && $this->role->slug === 'admin';
    }

    public function isCashier(): bool
    {
        return $this->role && $this->role->slug === 'cashier';
    }

    public function isStockManager(): bool
    {
        return $this->role && $this->role->slug === 'stock_manager';
    }

    public function isWaiter(): bool
    {
        return $this->role && $this->role->slug === 'waiter';
    }

    public function isKitchenStaff(): bool
    {
        return $this->role && $this->role->slug === 'kitchen_staff';
    }

    public function canTakeOrders(): bool
    {
        return $this->isAdmin() || $this->isCashier() || $this->isWaiter();
    }

    public function canUseKitchen(): bool
    {
        return $this->isAdmin() || $this->isKitchenStaff();
    }

    public function canBillOrders(): bool
    {
        return $this->isAdmin() || $this->isCashier();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
