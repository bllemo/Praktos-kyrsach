<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATES = [
        'placed' => 'Оформлен',
        'processing' => 'В обработке',
        'completed' => 'Завершён',
        'cancelled' => 'Отменён',
    ];

    public const TRANSITIONS = [
        'placed' => ['processing', 'cancelled'],
        'processing' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'user_id', 'promocode_id', 'checkout_key', 'status', 'subtotal', 'promo_discount', 'points_used',
        'points_earned', 'delivery_method', 'delivery_address', 'delivery_cost', 'total', 'consented_at', 'cancellation_reason',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
