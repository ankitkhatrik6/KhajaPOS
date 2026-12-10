<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenOrder extends Model
{
    protected $fillable = [
        'order_number',
        'waiter_id',
        'table_number',
        'customer_name',
        'customer_notes',
        'kitchen_notes',
        'subtotal',
        'tax',
        'total',
        'status',
        'kitchen_notified_at',
        'ready_at',
        'served_at',
        'sale_id',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'kitchen_notified_at' => 'datetime',
            'ready_at' => 'datetime',
            'served_at' => 'datetime',
        ];
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KitchenOrderItem::class)->orderBy('created_at', 'asc');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopePreparing($query)
    {
        return $query->where('status', 'preparing');
    }

    public function scopeReady($query)
    {
        return $query->where('status', 'ready');
    }

    public function scopeServed($query)
    {
        return $query->where('status', 'served');
    }

    public function scopeBilled($query)
    {
        return $query->where('status', 'billed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', ['billed', 'cancelled']);
    }

    public function scopeForWaiter($query, User $waiter)
    {
        return $query->where('waiter_id', $waiter->id);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'preparing' => 'Preparing',
            'ready' => 'Ready',
            'served' => 'Served',
            'billed' => 'Billed',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-amber-100 text-amber-800',
            'preparing' => 'bg-blue-100 text-blue-800',
            'ready' => 'bg-emerald-100 text-emerald-800',
            'served' => 'bg-indigo-100 text-indigo-800',
            'billed' => 'bg-slate-100 text-slate-800',
            'cancelled' => 'bg-rose-100 text-rose-800',
            default => 'bg-slate-100 text-slate-800',
        };
    }

    public function isReadyToServe(): bool
    {
        return $this->status === 'ready' && !$this->sale_id;
    }

    public function isBillable(): bool
    {
        return $this->status === 'served' && !$this->sale_id;
    }
}
