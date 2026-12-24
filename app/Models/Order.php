<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'postcode', 'house_number', 'street', 'city', 'latitude', 'longitude', 'distance_km', 'delivery_fee', 'subtotal', 'total', 'status', 'kitchen_user_id', 'courier_user_id', 'preparing_at', 'ready_at', 'on_way_at', 'delivered_at'])]
class Order extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'preparing_at' => 'datetime',
            'ready_at' => 'datetime',
            'on_way_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function kitchenUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kitchen_user_id');
    }

    public function courierUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_user_id');
    }
}
